<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\MessageDispatcher;
use App\Support\Branding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        return view('admin.settings', ['delay' => MessageDispatcher::delayBounds()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $lo = MessageDispatcher::LIMIT_MIN;
        $hi = MessageDispatcher::LIMIT_MAX;
        $data = $request->validate([
            'delay_min' => ['required', 'integer', "min:$lo", "max:$hi"],
            'delay_max' => ['required', 'integer', "min:$lo", "max:$hi", 'gte:delay_min'],
        ]);

        Setting::put($data);

        return back()->with('success', 'Pengaturan jeda acak disimpan.');
    }

    public function updateWatermark(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'watermark_text' => ['nullable', 'string', 'max:100'],
            'watermark_url' => ['nullable', 'url:http,https', 'max:255'],
        ]);

        Setting::put([
            'watermark_enabled' => $request->boolean('watermark_enabled') ? '1' : '0',
            'watermark_text' => $data['watermark_text'] ?? '',
            'watermark_url' => $data['watermark_url'] ?? null,
        ]);

        return back()->with('success', 'Pengaturan watermark disimpan.');
    }

    public function updateLogo(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => ['required', File::types(Branding::LOGO_EXTENSIONS)->max(Branding::LOGO_MAX_KILOBYTES)],
        ]);

        Branding::replaceLogo($request->file('logo'));

        return back()->with('success', 'Logo diperbarui.');
    }

    public function destroyLogo(): RedirectResponse
    {
        Branding::removeLogo();

        return back()->with('success', 'Logo dikembalikan ke bawaan.');
    }
}
