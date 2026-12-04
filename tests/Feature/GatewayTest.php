<?php

namespace Tests\Feature;

use App\Jobs\ForwardWebhookJob;
use App\Jobs\SendMessageJob;
use App\Models\Autoreply;
use App\Models\Device;
use App\Models\Message;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Services\MessageDispatcher;
use App\Support\Branding;
use App\Support\TemplateLibrary;
use App\Support\Watermark;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GatewayTest extends TestCase
{
    use RefreshDatabase;

    private function customer(int $quota = 10, bool $expired = false): User
    {
        $package = Package::firstOrCreate(['name' => 'Lite'], ['price' => 0, 'quota' => 1000, 'max_devices' => 1, 'duration_days' => 30]);

        return User::factory()->create([
            'package_id' => $package->id,
            'quota' => $quota,
            'package_expires_at' => $expired ? now()->subDay() : now()->addDays(30),
        ]);
    }

    private function device(User $user, string $status = 'connected'): Device
    {
        return $user->devices()->create(['name' => 'CS', 'status' => $status, 'phone' => '628111']);
    }

    private function fakeGowa(): void
    {
        Http::fake([
            '127.0.0.1:3100/send/*' => Http::sequence()
                ->push(['code' => 'SUCCESS', 'results' => ['message_id' => 'WA-1', 'status' => 'ok']])
                ->push(['code' => 'SUCCESS', 'results' => ['message_id' => 'WA-2', 'status' => 'ok']])
                ->push(['code' => 'SUCCESS', 'results' => ['message_id' => 'WA-3', 'status' => 'ok']]),
        ]);
    }

    private function webhook(Device $device, array $body, ?string $secret = null)
    {
        $json = json_encode($body);
        $sig = 'sha256='.hash_hmac('sha256', $json, $secret ?? $device->gowa_secret);

        return $this->call('POST', '/api/gowa/webhook/'.$device->gowa_id, [], [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $sig], $json);
    }

    public function test_send_rejects_unknown_token(): void
    {
        $this->postJson('/api/send', ['target' => '0812', 'message' => 'x'], ['Authorization' => 'nope'])
            ->assertStatus(401)->assertJson(['status' => false, 'reason' => 'invalid token']);
    }

    public function test_send_fonnte_style_targets_personalises_and_charges_quota(): void
    {
        $this->fakeGowa();
        $user = $this->customer(quota: 10);
        $device = $this->device($user);

        $response = $this->postJson('/api/send', [
            'target' => '08123456789|Budi|Jakarta, 628129876543|Sari, abc',
            'message' => 'Halo {name} dari {var1}',
        ], ['Authorization' => $device->token]);

        $response->assertOk()->assertJson([
            'status' => true,
            'process' => 'pending',
            'target' => ['628123456789', '628129876543'],
            'invalid' => ['abc'],
        ]);

        $this->assertSame(['sent', 'sent'], Message::orderBy('id')->pluck('status')->all());
        $this->assertSame('Halo Budi dari Jakarta', Message::orderBy('id')->first()->message);
        $this->assertSame(8, $user->fresh()->quota);

        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/send/message')
            && $r->hasHeader('X-Device-Id', $device->gowa_id)
            && $r['phone'] === '628123456789'
            && $r->hasHeader('Authorization'));
    }

    /** Value of a plain field in a multipart request sent to GOWA. */
    private function multipartField(HttpRequest $request, string $name): ?string
    {
        return collect($request->data())->firstWhere('name', $name)['contents'] ?? null;
    }

    public function test_uploaded_image_is_uploaded_to_gowa_instead_of_a_url(): void
    {
        Storage::fake('local');
        $this->fakeGowa();
        $user = $this->customer();
        $device = $this->device($user);

        $this->withHeaders(['Authorization' => $device->token, 'Accept' => 'application/json'])->post('/api/send', [
            'target' => '08123456789',
            'message' => 'Brosur',
            'file' => UploadedFile::fake()->image('promo.jpg'),
        ])->assertJson(['status' => true]);

        $message = Message::first();
        $this->assertSame(['sent', 'promo.jpg'], [$message->status, $message->filename]);
        Storage::disk('local')->assertExists($message->media_path);
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/send/image')
            && $r->isMultipart()
            && $r->hasFile('image', null, 'promo.jpg')
            && $this->multipartField($r, 'phone') === '628123456789'
            && str_starts_with((string) $this->multipartField($r, 'caption'), "Brosur\n\n_Dikirim via MyGateway_")
            && $this->multipartField($r, 'image_url') === null);
    }

    public function test_uploaded_pdf_is_sent_to_gowa_as_document(): void
    {
        Storage::fake('local');
        $this->fakeGowa();
        $device = $this->device($this->customer());

        $this->withHeaders(['Authorization' => $device->token, 'Accept' => 'application/json'])->post('/api/send', [
            'target' => '08123456789',
            'file' => UploadedFile::fake()->createWithContent('brosur.pdf', "%PDF-1.4\n%âãÏÓ\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"),
        ])->assertJson(['status' => true]);

        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/send/file') && $r->hasFile('file', null, 'brosur.pdf'));
    }

    public function test_send_refuses_media_url(): void
    {
        Http::fake();
        $device = $this->device($this->customer());

        $this->postJson('/api/send', ['target' => '08123456789', 'url' => 'https://8.8.8.8/promo.jpg'], ['Authorization' => $device->token])
            ->assertJson(['status' => false, 'reason' => 'url is not supported, upload the media as file']);

        $this->assertSame(0, Message::count());
        Http::assertNothingSent();
    }

    public function test_send_refuses_disallowed_file_type(): void
    {
        Storage::fake('local');
        $device = $this->device($this->customer());

        $this->withHeaders(['Authorization' => $device->token, 'Accept' => 'application/json'])->post('/api/send', [
            'target' => '08123456789',
            'file' => UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["c"]);'),
        ])->assertJson(['status' => false, 'reason' => 'file is invalid, not an allowed type or larger than 20MB']);

        $this->assertSame(0, Message::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_missing_media_file_fails_the_message_and_refunds_quota(): void
    {
        Storage::fake('local');
        Http::fake();
        $user = $this->customer(quota: 5);
        $device = $this->device($user);

        app(MessageDispatcher::class)->queue($device, MessageDispatcher::parseTargets('08123456789'), null, 'media/'.$user->id.'/gone.jpg', 'gone.jpg');

        $this->assertSame(['failed', 'media file not found'], [Message::first()->status, Message::first()->error]);
        $this->assertSame(5, $user->fresh()->quota);
        Http::assertNothingSent();
    }

    public function test_compose_form_uploads_one_file_for_every_target(): void
    {
        Storage::fake('local');
        $this->fakeGowa();
        $user = $this->customer();
        $device = $this->device($user);

        $this->actingAs($user)->post(route('messages.send'), [
            'device_id' => $device->id,
            'target' => "08123456789\n08129876543",
            'message' => 'Katalog',
            'file' => UploadedFile::fake()->image('katalog.png'),
        ])->assertRedirect(route('messages.index'));

        $paths = Message::pluck('media_path')->unique();
        $this->assertCount(1, $paths);
        Storage::disk('local')->assertExists($paths->first());
        Http::assertSentCount(2);
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/send/image') && $r->hasFile('image', null, 'katalog.png'));
    }

    public function test_broadcast_form_attaches_uploaded_file(): void
    {
        Storage::fake('local');
        $this->fakeGowa();
        $user = $this->customer();
        $device = $this->device($user);

        $this->actingAs($user)->post(route('broadcasts.store'), [
            'name' => 'Promo',
            'device_id' => $device->id,
            'audience' => 'manual',
            'targets' => '08123456789',
            'message' => 'Promo akhir tahun',
            'file' => UploadedFile::fake()->image('promo.jpg'),
            'delay_min' => MessageDispatcher::delayBounds()[0],
            'delay_max' => MessageDispatcher::delayBounds()[0],
        ])->assertRedirect();

        $broadcast = $user->broadcasts()->first();
        $this->assertSame('promo.jpg', $broadcast->filename);
        $this->assertSame($broadcast->media_path, Message::first()->media_path);
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/send/image') && $r->hasFile('image', null, 'promo.jpg'));
    }

    public function test_forms_reject_disallowed_file_type(): void
    {
        Storage::fake('local');
        $user = $this->customer();
        $device = $this->device($user);

        $this->actingAs($user)->post(route('messages.send'), [
            'device_id' => $device->id,
            'target' => '08123456789',
            'file' => UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["c"]);'),
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, Message::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_autoreply_sends_its_uploaded_file(): void
    {
        Storage::fake('local');
        $this->fakeGowa();
        Queue::fake([ForwardWebhookJob::class]);
        $user = $this->customer();
        $device = $this->device($user);

        $this->actingAs($user)->post(route('autoreplies.store'), [
            'match_type' => 'contains',
            'keyword' => 'katalog',
            'reply' => 'Ini katalog kami',
            'file' => UploadedFile::fake()->createWithContent('katalog.pdf', "%PDF-1.4\n%âãÏÓ\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"),
        ])->assertRedirect();

        $this->webhook($device, ['event' => 'message', 'payload' => [
            'id' => 'IN-1', 'chat_id' => '628555@s.whatsapp.net', 'from' => '628555@s.whatsapp.net',
            'from_name' => 'Rina', 'is_from_me' => false, 'body' => 'minta katalog',
        ]])->assertOk();

        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/send/file')
            && $r->hasFile('file', null, 'katalog.pdf')
            && str_starts_with((string) $this->multipartField($r, 'caption'), 'Ini katalog kami'));
    }

    public function test_quota_and_expiry_block_sending(): void
    {
        $user = $this->customer(quota: 1);
        $device = $this->device($user);

        $this->postJson('/api/send', ['target' => '0811111111,0822222222', 'message' => 'x'], ['Authorization' => $device->token])
            ->assertJson(['status' => false, 'reason' => 'quota not enough']);

        $expired = $this->customer(quota: 100, expired: true);
        $expiredDevice = $this->device($expired);
        $this->postJson('/api/send', ['target' => '0811111111', 'message' => 'x'], ['Authorization' => $expiredDevice->token])
            ->assertJson(['status' => false, 'reason' => 'package expired']);

        $this->assertSame(0, Message::count());
    }

    public function test_failed_send_refunds_quota(): void
    {
        Http::fake(['127.0.0.1:3100/*' => Http::response(['code' => 'ERROR', 'message' => 'not logged in'], 500)]);
        $user = $this->customer(quota: 5);
        $device = $this->device($user);

        $this->postJson('/api/send', ['target' => '08123456789', 'message' => 'x'], ['Authorization' => $device->token])->assertOk();

        $message = Message::first();
        $this->assertSame('failed', $message->status);
        $this->assertSame('not logged in', $message->error);
        $this->assertSame(5, $user->fresh()->quota);
    }

    public function test_customer_messages_carry_watermark_with_link_but_stored_text_does_not(): void
    {
        $this->fakeGowa();
        Setting::put(['watermark_url' => 'https://mygateway.id']);
        $device = $this->device($this->customer());

        $this->postJson('/api/send', ['target' => '08123456789', 'message' => 'Pesanan dikirim'], ['Authorization' => $device->token])->assertOk();

        Http::assertSent(fn (HttpRequest $r) => $r['message'] === "Pesanan dikirim\n\n_Dikirim via MyGateway_ · https://mygateway.id");
        $this->assertSame('Pesanan dikirim', Message::first()->message);
    }

    public function test_admin_messages_and_disabled_watermark_send_plain_text(): void
    {
        $this->fakeGowa();
        $admin = User::factory()->create(['role' => 'admin']);
        $adminDevice = $this->device($admin);
        $customerDevice = $this->device($this->customer());

        $this->postJson('/api/send', ['target' => '08123456789', 'message' => 'Dari admin'], ['Authorization' => $adminDevice->token])->assertOk();
        Setting::put(['watermark_enabled' => '0']);
        $this->postJson('/api/send', ['target' => '08123456789', 'message' => 'Dari pelanggan'], ['Authorization' => $customerDevice->token])->assertOk();

        Http::assertSent(fn (HttpRequest $r) => $r['message'] === 'Dari admin');
        Http::assertSent(fn (HttpRequest $r) => $r['message'] === 'Dari pelanggan');
    }

    public function test_template_use_links_prefill_the_message_forms(): void
    {
        $user = $this->customer();
        $this->device($user);
        $template = TemplateLibrary::find('promo-diskon');

        $this->actingAs($user)->get(route('templates'))
            ->assertSee($template['title'])
            ->assertSee(route('messages.compose', ['template' => 'promo-diskon']));
        $this->actingAs($user)->get(route('messages.compose', ['template' => 'promo-diskon']))->assertSee($template['body']);
        $this->actingAs($user)->get(route('broadcasts.create', ['template' => 'promo-diskon']))->assertSee($template['body']);
        $this->actingAs($user)->get(route('messages.compose', ['template' => 'tidak-ada']))->assertOk()->assertDontSee($template['body']);
    }

    public function test_admin_uploaded_logo_replaces_the_old_one_and_shows_on_pages(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.settings.logo'), ['logo' => UploadedFile::fake()->image('lama.png')])->assertSessionHasNoErrors();
        $oldPath = Branding::logoPath();
        $this->actingAs($admin)->post(route('admin.settings.logo'), ['logo' => UploadedFile::fake()->image('baru.png')])->assertSessionHasNoErrors();
        $newPath = Branding::logoPath();

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
        $this->actingAs($admin)->get(route('dashboard'))->assertSee('storage/'.$newPath);
        auth()->logout();
        $this->get(route('login'))->assertSee('storage/'.$newPath);
        $this->get(route('home'))->assertSee('storage/'.$newPath);
    }

    public function test_logo_removal_restores_default_and_only_admin_may_change_logo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.settings.logo'), ['logo' => UploadedFile::fake()->image('logo.png')]);
        $path = Branding::logoPath();

        $this->actingAs($this->customer())->post(route('admin.settings.logo'), ['logo' => UploadedFile::fake()->image('x.png')])->assertForbidden();
        $this->actingAs($this->customer())->delete(route('admin.settings.logo.destroy'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.settings.logo'), ['logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg onload="alert(1)"/>')])
            ->assertSessionHasErrors('logo');
        $this->actingAs($admin)->post(route('admin.settings.logo'), ['logo' => UploadedFile::fake()->image('besar.png')->size(5 * 1024 + 1)])
            ->assertSessionHasErrors('logo');
        $this->assertSame($path, Branding::logoPath());

        $this->actingAs($admin)->delete(route('admin.settings.logo.destroy'))->assertSessionHasNoErrors();
        $this->assertNull(Branding::logoPath());
        Storage::disk('public')->assertMissing($path);
    }

    public function test_only_admin_can_change_watermark_and_link_must_be_a_web_url(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $settings = ['watermark_enabled' => '1', 'watermark_text' => 'Kirim via MyGateway', 'watermark_url' => 'https://mygateway.id'];

        $this->actingAs($this->customer())->put(route('admin.settings.watermark'), $settings)->assertForbidden();
        $this->actingAs($admin)->put(route('admin.settings.watermark'), [...$settings, 'watermark_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('watermark_url');
        $this->actingAs($admin)->put(route('admin.settings.watermark'), $settings)->assertSessionHasNoErrors();

        $this->assertSame('_Kirim via MyGateway_ · https://mygateway.id', Watermark::footer());
    }

    public function test_superadmin_sets_random_delay_range_that_senders_cannot_escape(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $user = $this->customer();
        $device = $this->device($user);

        $this->actingAs($user)->put(route('admin.settings.update'), ['delay_min' => 20, 'delay_max' => 30])->assertForbidden();
        $this->actingAs($admin)->put(route('admin.settings.update'), ['delay_min' => 30, 'delay_max' => 20])->assertSessionHasErrors('delay_max');
        $this->actingAs($admin)->put(route('admin.settings.update'), ['delay_min' => 20, 'delay_max' => 30])->assertSessionHasNoErrors();
        $this->assertSame([20, 30], MessageDispatcher::delayBounds());

        $at = now()->addHour()->startOfMinute();
        // "delay=1" is below the admin's minimum, so it is raised to 20 seconds.
        $this->postJson('/api/send', [
            'target' => '0811111111,0822222222,0833333333',
            'message' => 'x',
            'schedule' => $at->timestamp,
            'delay' => '1',
        ], ['Authorization' => $device->token])->assertJson(['status' => true]);

        $times = Message::orderBy('id')->pluck('scheduled_at');
        $this->assertTrue($times[1]->equalTo($at->copy()->addSeconds(20)));
        $this->assertTrue($times[2]->equalTo($at->copy()->addSeconds(40)));

        // Without a delay the admin's random range applies.
        Message::query()->delete();
        $this->postJson('/api/send', ['target' => '0811111111,0822222222', 'message' => 'x', 'schedule' => $at->timestamp],
            ['Authorization' => $device->token])->assertJson(['status' => true]);
        $gap = $at->diffInSeconds(Message::orderBy('id')->pluck('scheduled_at')[1]);
        $this->assertGreaterThanOrEqual(20, $gap);
        $this->assertLessThanOrEqual(30, $gap);
    }

    public function test_scheduled_and_delayed_messages_are_queued_for_later(): void
    {
        Queue::fake();
        $user = $this->customer();
        $device = $this->device($user);
        $at = now()->addHour()->startOfMinute();

        $this->postJson('/api/send', [
            'target' => '0811111111,0822222222',
            'message' => 'x',
            'schedule' => $at->timestamp,
            'delay' => '10',
        ], ['Authorization' => $device->token])->assertJson(['status' => true]);

        $times = Message::orderBy('id')->pluck('scheduled_at');
        $this->assertTrue($times[0]->equalTo($at));
        $this->assertTrue($times[1]->equalTo($at->copy()->addSeconds(10)));
        Queue::assertPushed(SendMessageJob::class, 2);
    }

    public function test_webhook_rejects_bad_signature(): void
    {
        $device = $this->device($this->customer());

        $this->webhook($device, ['event' => 'message', 'payload' => []], 'wrong-secret')->assertStatus(401);
    }

    public function test_incoming_message_is_stored_forwarded_and_autoreplied(): void
    {
        $this->fakeGowa();
        Queue::fake([ForwardWebhookJob::class]);
        $user = $this->customer(quota: 10);
        $device = $this->device($user);
        $device->update(['webhook_url' => 'https://example.com/hook']);
        Autoreply::create(['user_id' => $user->id, 'match_type' => 'contains', 'keyword' => 'harga|price', 'reply' => 'Harga mulai 10rb']);
        Autoreply::create(['user_id' => $user->id, 'match_type' => 'any', 'reply' => 'Default']);

        $this->webhook($device, ['event' => 'message', 'payload' => [
            'id' => 'IN-1', 'chat_id' => '628555@s.whatsapp.net', 'from' => '628555@s.whatsapp.net',
            'from_name' => 'Rina', 'is_from_me' => false, 'body' => 'Berapa HARGA nya?',
        ]])->assertOk();

        $this->assertDatabaseHas('messages', ['direction' => 'in', 'target' => '628555', 'name' => 'Rina', 'status' => 'received']);
        $this->assertDatabaseHas('messages', ['direction' => 'out', 'source' => 'autoreply', 'target' => '628555', 'message' => 'Harga mulai 10rb', 'status' => 'sent']);
        Queue::assertPushed(ForwardWebhookJob::class, fn ($job) => $job->payload['sender'] === '628555' && $job->payload['message'] === 'Berapa HARGA nya?');
    }

    public function test_group_messages_skip_private_only_autoreply_and_own_messages_are_ignored(): void
    {
        Http::fake();
        $user = $this->customer();
        $device = $this->device($user);
        Autoreply::create(['user_id' => $user->id, 'match_type' => 'any', 'reply' => 'Hi', 'only_private' => true]);

        $this->webhook($device, ['event' => 'message', 'payload' => [
            'id' => 'G-1', 'chat_id' => '120363@g.us', 'from' => '628777@s.whatsapp.net', 'is_from_me' => false, 'body' => 'halo',
        ]])->assertOk();
        $this->webhook($device, ['event' => 'message', 'payload' => [
            'id' => 'ME-1', 'chat_id' => '628777@s.whatsapp.net', 'from' => '628111@s.whatsapp.net', 'is_from_me' => true, 'body' => 'halo',
        ]])->assertOk();

        $this->assertSame(0, Message::where('direction', 'out')->count());
        $this->assertSame(1, Message::where('direction', 'in')->count());
        Http::assertNothingSent();
    }

    public function test_ack_moves_status_to_delivered_then_read(): void
    {
        $user = $this->customer();
        $device = $this->device($user);
        $m = Message::create(['user_id' => $user->id, 'device_id' => $device->id, 'target' => '628123', 'status' => 'sent', 'wa_message_id' => 'WA-9']);

        $this->webhook($device, ['event' => 'message.ack', 'payload' => ['ids' => ['WA-9'], 'receipt_type' => 'delivered']])->assertOk();
        $this->assertSame('delivered', $m->fresh()->status);

        $this->webhook($device, ['event' => 'message.ack', 'payload' => ['ids' => ['WA-9'], 'receipt_type' => 'read']])->assertOk();
        $this->assertSame('read', $m->fresh()->status);

        // A late "delivered" must not downgrade a read message.
        $this->webhook($device, ['event' => 'message.ack', 'payload' => ['ids' => ['WA-9'], 'receipt_type' => 'delivered']])->assertOk();
        $this->assertSame('read', $m->fresh()->status);
    }

    public function test_logged_out_event_marks_device_disconnected(): void
    {
        $device = $this->device($this->customer());

        $this->webhook($device, ['event' => 'device.logged_out', 'payload' => []])->assertOk();

        $this->assertSame('disconnected', $device->fresh()->status);
    }

    public function test_users_cannot_see_each_others_devices_or_messages(): void
    {
        $owner = $this->customer();
        $device = $this->device($owner);
        $other = User::factory()->create();
        $message = Message::create(['user_id' => $owner->id, 'device_id' => $device->id, 'target' => '628', 'status' => 'pending']);

        $this->actingAs($other)->get(route('devices.show', $device))->assertNotFound();
        $this->actingAs($other)->post(route('devices.token', $device))->assertNotFound();
        $this->actingAs($other)->post(route('messages.cancel', $message))->assertNotFound();
        $this->actingAs($other)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_device_limit_follows_package(): void
    {
        Http::fake(['127.0.0.1:3100/devices' => Http::response(['code' => 'SUCCESS', 'results' => ['id' => 'x']])]);
        $user = $this->customer();
        $this->device($user);

        $this->actingAs($user)->post(route('devices.store'), ['name' => 'Kedua'])
            ->assertSessionHas('error');
        $this->assertSame(1, $user->devices()->count());
    }

    public function test_registration_gets_default_package(): void
    {
        Package::create(['name' => 'Free', 'price' => 0, 'quota' => 100, 'max_devices' => 1, 'duration_days' => 7]);

        $this->post('/register', [
            'name' => 'Toko A', 'email' => 'a@example.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'a@example.com')->first();
        $this->assertSame(100, $user->quota);
        $this->assertSame('Free', $user->package->name);
        $this->assertTrue($user->package_expires_at->isFuture());
    }

    public function test_pages_render(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $device = $this->device($admin, 'disconnected');
        Http::fake(['127.0.0.1:3100/*' => Http::response(['code' => 'SUCCESS', 'results' => ['is_connected' => false, 'is_logged_in' => false]])]);

        foreach (['dashboard', 'devices.index', 'messages.compose', 'messages.index', 'contacts.index', 'broadcasts.index',
            'broadcasts.create', 'autoreplies.index', 'templates', 'tips', 'packages', 'admin.users.index', 'admin.packages.index', 'admin.settings.index'] as $route) {
            $response = $this->actingAs($admin)->get(route($route));
            $this->assertSame(200, $response->status(), "$route returned {$response->status()} ".$response->headers->get('Location'));
        }
        $this->actingAs($admin)->get(route('devices.show', $device))->assertOk()->assertSee($device->name);
        // Signed-in users can open the landing page ("Kunjungi situs") and get a link back to the dashboard.
        $this->get('/')->assertOk()->assertSee(route('dashboard'));
    }
}
