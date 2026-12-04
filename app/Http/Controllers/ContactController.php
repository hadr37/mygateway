<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $contacts = $user->contacts()
            ->when($request->filled('group'), fn ($q) => $q->where('group_name', $request->input('group')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->input('q').'%')
                ->orWhere('phone', 'like', '%'.$request->input('q').'%')))
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        $groups = $user->contacts()->whereNotNull('group_name')->distinct()->orderBy('group_name')->pluck('group_name');

        return view('contacts.index', compact('contacts', 'groups'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $request->user()->contacts()->updateOrCreate(
            ['phone' => $data['phone'], 'group_name' => $data['group_name']],
            $data,
        );

        return back()->with('success', 'Kontak disimpan.');
    }

    public function update(Request $request, Contact $contact): RedirectResponse
    {
        $this->owned($contact);
        $contact->update($this->validated($request));

        return back()->with('success', 'Kontak diperbarui.');
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        $this->owned($contact);
        $contact->delete();

        return back()->with('success', 'Kontak dihapus.');
    }

    public function destroyGroup(Request $request): RedirectResponse
    {
        $group = (string) $request->input('group');
        $deleted = $request->user()->contacts()->where('group_name', $group)->delete();

        return redirect()->route('contacts.index')->with('success', "$deleted kontak di grup \"$group\" dihapus.");
    }

    /**
     * CSV columns: phone,name,group,var1,var2,... (header row optional).
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'group_name' => ['nullable', 'string', 'max:60'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $user = $request->user();
        $imported = $skipped = 0;
        $first = true;

        while (($row = fgetcsv($handle, 0, $this->delimiter($request->file('file')->getRealPath()))) !== false) {
            $row = array_map(fn ($v) => trim((string) $v), $row);
            if ($first) {
                $first = false;
                if (! preg_match('/\d{6,}/', $row[0] ?? '')) {
                    continue; // header row
                }
            }

            $phone = Phone::normalize($row[0] ?? '');
            if (! $phone || Phone::isGroup($phone)) {
                $skipped++;

                continue;
            }

            $group = $request->input('group_name') ?: (($row[2] ?? '') !== '' ? $row[2] : null);
            $user->contacts()->updateOrCreate(
                ['phone' => $phone, 'group_name' => $group],
                ['name' => ($row[1] ?? '') ?: null, 'variables' => array_values(array_slice($row, 3)) ?: null],
            );
            $imported++;
        }
        fclose($handle);

        return back()->with('success', "$imported kontak diimpor, $skipped baris dilewati.");
    }

    private function delimiter(string $path): string
    {
        $line = (string) fgets(fopen($path, 'r'));

        return substr_count($line, ';') > substr_count($line, ',') ? ';' : ',';
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'group_name' => ['nullable', 'string', 'max:60'],
            'variables' => ['nullable', 'string', 'max:500'],
        ]);

        $phone = Phone::normalize($data['phone']);
        abort_if(! $phone || Phone::isGroup($phone), 422, 'Nomor tidak valid');

        return [
            'name' => $data['name'] ?? null,
            'phone' => $phone,
            'group_name' => ($data['group_name'] ?? '') !== '' ? $data['group_name'] : null,
            'variables' => ($data['variables'] ?? '') !== '' ? array_map('trim', explode('|', $data['variables'])) : null,
        ];
    }
}
