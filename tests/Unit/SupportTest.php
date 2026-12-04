<?php

namespace Tests\Unit;

use App\Models\Autoreply;
use App\Services\MessageDispatcher;
use App\Support\MessageTemplate;
use App\Support\Phone;
use App\Support\SafeUrl;
use App\Support\TemplateLibrary;
use Tests\TestCase;

class SupportTest extends TestCase
{
    public function test_phone_normalisation(): void
    {
        $this->assertSame('628123456789', Phone::normalize('0812-3456-789'));
        $this->assertSame('628123456789', Phone::normalize('+62 812 3456 789'));
        $this->assertSame('60123456789', Phone::normalize('0123456789', '60'));
        $this->assertSame('0123456789', Phone::normalize('0123456789', '0'));
        $this->assertSame('120363012345@g.us', Phone::normalize('120363012345@g.us'));
        $this->assertSame('628123456789', Phone::normalize('628123456789@s.whatsapp.net'));
        $this->assertNull(Phone::normalize('abc'));
        $this->assertNull(Phone::normalize('bad@g.us; rm'));
    }

    public function test_template_variables_and_spintax(): void
    {
        $this->assertSame('Halo Budi dari Bandung', MessageTemplate::render('Halo {name} dari {var1}', 'Budi', ['Bandung']));
        $out = MessageTemplate::render('{Hai|Halo} {name}', 'Sari');
        $this->assertContains($out, ['Hai Sari', 'Halo Sari']);
    }

    public function test_every_ready_made_template_fills_all_its_placeholders(): void
    {
        foreach (TemplateLibrary::all() as $template) {
            foreach (array_keys($template['variables']) as $var) {
                $this->assertStringContainsString('{'.$var.'}', $template['body'], $template['slug']);
            }
            $rendered = MessageTemplate::render($template['body'], $template['sample']['name'], $template['sample']['vars']);
            $this->assertDoesNotMatchRegularExpression('/[{}]/', $rendered, $template['slug']);
        }
    }

    public function test_delay_and_target_parsing(): void
    {
        $bounds = [1, 10];
        $this->assertSame([5, 5], MessageDispatcher::parseDelay('5', $bounds));
        $this->assertSame([3, 10], MessageDispatcher::parseDelay('10-3', $bounds));
        // Jeda selalu aktif: kosong pakai rentang superadmin, nilai dibatasi ke rentang itu.
        $this->assertSame([1, 10], MessageDispatcher::parseDelay(null, $bounds));
        $this->assertSame([1, 1], MessageDispatcher::parseDelay('0', $bounds));
        $this->assertSame([5, 10], MessageDispatcher::parseDelay('5-60', $bounds));
        $this->assertSame([10, 10], MessageDispatcher::parseDelay('30', $bounds));

        $t = MessageDispatcher::parseTargets("0811111111|Ani|x|y\n0822222222");
        $this->assertSame('62811111111', $t[0]['target']);
        $this->assertSame('Ani', $t[0]['name']);
        $this->assertSame(['x', 'y'], $t[0]['vars']);
        $this->assertSame('62822222222', $t[1]['target']);
    }

    public function test_safe_url_blocks_internal_targets(): void
    {
        config(['gowa.allow_private_urls' => false]);
        $this->assertFalse(SafeUrl::allowed('http://127.0.0.1:3100/devices'));
        $this->assertFalse(SafeUrl::allowed('http://192.168.1.1/x'));
        $this->assertFalse(SafeUrl::allowed('http://169.254.169.254/latest'));
        $this->assertFalse(SafeUrl::allowed('file:///etc/passwd'));
        $this->assertTrue(SafeUrl::allowed('https://8.8.8.8/a.jpg'));
    }

    public function test_autoreply_matching(): void
    {
        $exact = new Autoreply(['match_type' => 'exact', 'keyword' => 'halo|hai']);
        $this->assertTrue($exact->matches(' HALO '));
        $this->assertFalse($exact->matches('halo kak'));

        $contains = new Autoreply(['match_type' => 'contains', 'keyword' => 'harga']);
        $this->assertTrue($contains->matches('berapa harga ini'));

        $starts = new Autoreply(['match_type' => 'starts_with', 'keyword' => '#info']);
        $this->assertTrue($starts->matches('#info produk'));
        $this->assertFalse($starts->matches('minta #info'));
    }
}
