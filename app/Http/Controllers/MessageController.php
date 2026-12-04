<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Services\MessageDispatcher;
use App\Support\MediaFile;
use App\Support\TemplateLibrary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MessageController extends Controller
{
    private function filtered(Request $request)
    {
        return $request->user()->messages()
            ->with('device:id,name')
            ->when($request->filled('device_id'), fn ($q) => $q->where('device_id', $request->integer('device_id')))
            ->when($request->filled('direction'), fn ($q) => $q->where('direction', $request->input('direction')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('target', 'like', '%'.$request->input('q').'%')
                ->orWhere('message', 'like', '%'.$request->input('q').'%')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
            ->latest('id');
    }

    public function index(Request $request): View
    {
        return view('messages.index', [
            'messages' => $this->filtered($request)->paginate(50)->withQueryString(),
            'devices' => $request->user()->devices()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'device', 'direction', 'source', 'target', 'name', 'message', 'file', 'status', 'error', 'scheduled_at', 'sent_at', 'delivered_at', 'read_at', 'created_at']);
            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $m) {
                    fputcsv($out, array_map([self::class, 'csvSafe'], [$m->id, $m->device?->name, $m->direction, $m->source, $m->target, $m->name, $m->message, $m->filename, $m->status, $m->error,
                        $m->scheduled_at, $m->sent_at, $m->delivered_at, $m->read_at, $m->created_at]));
                }
            });
            fclose($out);
        }, 'laporan-pesan-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    /** Stop spreadsheet apps from running text such as "=HYPERLINK(...)" as a formula. */
    public static function csvSafe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    public function cancel(Message $message): RedirectResponse
    {
        $this->owned($message);
        Message::whereKey($message->id)->where('status', 'pending')->update(['status' => 'cancelled', 'error' => 'cancelled by user']);
        $message->broadcast?->refreshProgress();

        return back()->with('success', 'Pesan dibatalkan (jika belum terkirim).');
    }

    public function compose(Request $request): View
    {
        return view('messages.compose', [
            'devices' => $request->user()->devices()->orderBy('name')->get(),
            'templateBody' => TemplateLibrary::body($request->query('template')),
        ]);
    }

    public function send(Request $request, MessageDispatcher $dispatcher): RedirectResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'integer'],
            'target' => ['required', 'string'],
            'message' => ['nullable', 'string', 'max:4000'],
            'file' => MediaFile::rules(),
            'schedule' => ['nullable', 'date'],
            'delay' => ['nullable', 'regex:/^\d+(\s*-\s*\d+)?$/'],
        ]);
        $device = $request->user()->devices()->findOrFail($data['device_id']);
        $media = $request->hasFile('file') ? MediaFile::store($request->file('file'), $device->user_id) : ['media_path' => null, 'filename' => null];

        try {
            $queued = $dispatcher->queue(
                $device,
                MessageDispatcher::parseTargets($data['target']),
                $data['message'] ?? null,
                $media['media_path'],
                $media['filename'],
                ! empty($data['schedule']) ? Carbon::parse($data['schedule']) : null,
                MessageDispatcher::parseDelay($data['delay'] ?? null),
                'web',
            );
        } catch (InvalidArgumentException $e) {
            MediaFile::delete($media['media_path']);

            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('messages.index')->with('success', count($queued).' pesan masuk antrean.');
    }
}
