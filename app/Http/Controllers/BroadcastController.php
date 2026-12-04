<?php

namespace App\Http\Controllers;

use App\Models\Broadcast;
use App\Services\MessageDispatcher;
use App\Support\MediaFile;
use App\Support\TemplateLibrary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class BroadcastController extends Controller
{
    public function index(Request $request): View
    {
        return view('broadcasts.index', [
            'broadcasts' => $request->user()->broadcasts()->with('device:id,name')->latest()->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        return view('broadcasts.create', [
            'devices' => $user->devices()->orderBy('name')->get(),
            'groups' => $user->contacts()->whereNotNull('group_name')
                ->selectRaw('group_name, count(*) as total')->groupBy('group_name')->orderBy('group_name')->get(),
            'allContacts' => $user->contacts()->count(),
            'delayBounds' => MessageDispatcher::delayBounds(),
            'templateBody' => TemplateLibrary::body($request->query('template')),
        ]);
    }

    public function store(Request $request, MessageDispatcher $dispatcher): RedirectResponse
    {
        $user = $request->user();
        [$lo, $hi] = MessageDispatcher::delayBounds();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'device_id' => ['required', 'integer'],
            'audience' => ['required', 'in:group,all,manual'],
            'group_name' => ['required_if:audience,group', 'nullable', 'string'],
            'targets' => ['required_if:audience,manual', 'nullable', 'string'],
            'message' => ['nullable', 'string', 'max:4000'],
            'file' => MediaFile::rules(),
            'delay_min' => ['required', 'integer', 'min:'.$lo, 'max:'.$hi],
            'delay_max' => ['required', 'integer', 'min:'.$lo, 'max:'.$hi, 'gte:delay_min'],
            'starts_at' => ['nullable', 'date'],
        ]);

        $device = $user->devices()->findOrFail($data['device_id']);

        $recipients = match ($data['audience']) {
            'manual' => MessageDispatcher::parseTargets($data['targets'] ?? ''),
            default => $user->contacts()
                ->when($data['audience'] === 'group', fn ($q) => $q->where('group_name', $data['group_name']))
                ->get()
                ->unique('phone')
                ->map(fn ($c) => ['target' => $c->phone, 'name' => $c->name, 'vars' => $c->variables ?? []])
                ->values()->all(),
        };
        $recipients = array_values(array_filter($recipients, fn ($r) => ! empty($r['target'])));

        if ($recipients === []) {
            return back()->withInput()->with('error', 'Tidak ada penerima yang valid.');
        }

        $startsAt = ! empty($data['starts_at']) ? Carbon::parse($data['starts_at']) : null;
        // One stored file is shared by every message of the broadcast.
        $media = $request->hasFile('file') ? MediaFile::store($request->file('file'), $user->id) : ['media_path' => null, 'filename' => null];

        try {
            $broadcast = DB::transaction(function () use ($user, $device, $data, $media, $recipients, $startsAt, $dispatcher) {
                $broadcast = $user->broadcasts()->create([
                    'device_id' => $device->id,
                    'name' => $data['name'],
                    'message' => $data['message'] ?? null,
                    ...$media,
                    'delay_min' => $data['delay_min'],
                    'delay_max' => $data['delay_max'],
                    'total' => count($recipients),
                    'starts_at' => $startsAt ?? now(),
                    'status' => 'running',
                ]);

                $dispatcher->queue($device, $recipients, $data['message'] ?? null, $media['media_path'], $media['filename'], $startsAt,
                    [$data['delay_min'], $data['delay_max']], 'broadcast', $broadcast);

                return $broadcast;
            });
        } catch (InvalidArgumentException $e) {
            MediaFile::delete($media['media_path']);

            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('broadcasts.show', $broadcast)->with('success', 'Broadcast dijadwalkan ke '.count($recipients).' penerima.');
    }

    public function show(Broadcast $broadcast): View
    {
        $this->owned($broadcast);
        $broadcast->refreshProgress();

        return view('broadcasts.show', [
            'broadcast' => $broadcast->load('device:id,name'),
            'messages' => $broadcast->messages()->orderBy('scheduled_at')->paginate(100),
        ]);
    }

    public function cancel(Broadcast $broadcast): RedirectResponse
    {
        $this->owned($broadcast);
        $cancelled = $broadcast->messages()->where('status', 'pending')->update(['status' => 'cancelled', 'error' => 'cancelled by user']);
        $broadcast->forceFill(['status' => 'cancelled'])->save();
        $broadcast->refreshProgress();

        return back()->with('success', "$cancelled pesan yang belum terkirim dibatalkan.");
    }
}
