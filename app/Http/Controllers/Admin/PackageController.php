<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        return view('admin.packages', ['packages' => Package::withCount('users')->orderBy('price')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Package::create($this->validated($request));

        return back()->with('success', 'Paket ditambahkan.');
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $package->update($this->validated($request, $package));

        return back()->with('success', 'Paket diperbarui.');
    }

    public function destroy(Package $package): RedirectResponse
    {
        if ($package->users()->exists()) {
            return back()->with('error', 'Paket masih dipakai pengguna; nonaktifkan saja.');
        }
        $package->delete();

        return back()->with('success', 'Paket dihapus.');
    }

    private function validated(Request $request, ?Package $package = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('packages', 'name')->ignore($package)],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:0'],
            'quota' => ['required', 'integer', 'min:0'],
            'max_devices' => ['required', 'integer', 'min:1'],
            'duration_days' => ['required', 'integer', 'min:1'],
        ]);

        return [...$data, 'is_active' => $request->boolean('is_active')];
    }
}
