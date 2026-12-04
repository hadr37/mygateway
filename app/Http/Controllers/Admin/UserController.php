<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::with('package')
            ->withCount('devices')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->input('q').'%')
                ->orWhere('email', 'like', '%'.$request->input('q').'%')))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.users', ['users' => $users, 'packages' => Package::orderBy('price')->get()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(['user', 'admin'])],
            'package_id' => ['nullable', 'exists:packages,id'],
            'quota' => ['required', 'integer', 'min:0'],
            'package_expires_at' => ['nullable', 'date'],
        ]);

        if ($user->is($request->user()) && $data['role'] !== 'admin') {
            return back()->with('error', 'Anda tidak bisa mencabut peran admin dari akun sendiri.');
        }

        $user->update([...$data, 'is_active' => $request->boolean('is_active')]);

        return back()->with('success', "Pengguna {$user->email} diperbarui.");
    }

    /** Assign a package: reset quota to the package quota and extend expiry. */
    public function assignPackage(Request $request, User $user): RedirectResponse
    {
        $package = Package::findOrFail($request->integer('package_id'));
        $base = $user->package_expires_at && $user->package_expires_at->isFuture() && $user->package_id === $package->id
            ? $user->package_expires_at : now();

        $user->update([
            'package_id' => $package->id,
            'quota' => $user->package_id === $package->id ? $user->quota + $package->quota : $package->quota,
            'package_expires_at' => $base->copy()->addDays($package->duration_days),
        ]);

        return back()->with('success', "Paket {$package->name} diberikan ke {$user->email}.");
    }
}
