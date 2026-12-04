<?php

namespace App\Http\Controllers;

use App\Models\Autoreply;
use App\Support\MediaFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AutoreplyController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('autoreplies.index', [
            'rules' => $user->autoreplies()->with('device:id,name')->orderBy('id')->get(),
            'devices' => $user->devices()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->autoreplies()->create($this->validated($request));

        return back()->with('success', 'Autoreply ditambahkan.');
    }

    public function update(Request $request, Autoreply $autoreply): RedirectResponse
    {
        $this->owned($autoreply);
        $autoreply->update($this->validated($request));

        return back()->with('success', 'Autoreply diperbarui.');
    }

    public function toggle(Autoreply $autoreply): RedirectResponse
    {
        $this->owned($autoreply);
        $autoreply->update(['is_active' => ! $autoreply->is_active]);

        return back();
    }

    public function destroy(Autoreply $autoreply): RedirectResponse
    {
        $this->owned($autoreply);
        $autoreply->delete();

        return back()->with('success', 'Autoreply dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'device_id' => ['nullable', 'integer', Rule::exists('devices', 'id')->where('user_id', $request->user()->id)],
            'match_type' => ['required', Rule::in(array_keys(Autoreply::MATCH_TYPES))],
            'keyword' => ['required_unless:match_type,any', 'nullable', 'string', 'max:255'],
            'reply' => ['required', 'string', 'max:4000'],
            'file' => MediaFile::rules(),
        ]);
        unset($data['file']);

        // Without a new upload, an update keeps the rule's current media.
        $media = $request->hasFile('file') ? MediaFile::store($request->file('file'), $request->user()->id) : [];

        return [
            ...$data,
            ...$media,
            'device_id' => $data['device_id'] ?? null,
            'only_private' => $request->boolean('only_private'),
            'is_active' => $request->boolean('is_active', true),
        ];
    }
}
