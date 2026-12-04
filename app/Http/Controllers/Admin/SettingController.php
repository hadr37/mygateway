<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\MessageDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
}
