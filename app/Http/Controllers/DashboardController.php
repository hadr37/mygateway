<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('package');
        $messages = $user->messages();

        $stats = [
            'devices' => $user->devices()->count(),
            'connected' => $user->devices()->where('status', 'connected')->count(),
            'sent_today' => (clone $messages)->where('direction', 'out')->whereIn('status', ['sent', 'delivered', 'read'])->whereDate('sent_at', today())->count(),
            'failed_today' => (clone $messages)->where('status', 'failed')->whereDate('updated_at', today())->count(),
            'pending' => (clone $messages)->whereIn('status', ['pending', 'processing'])->count(),
            'received_today' => (clone $messages)->where('direction', 'in')->whereDate('created_at', today())->count(),
        ];

        $recent = $user->messages()->with('device:id,name')->latest('id')->limit(10)->get();

        return view('dashboard', compact('user', 'stats', 'recent'));
    }

    public function packages(Request $request): View
    {
        return view('packages', [
            'user' => $request->user()->load('package'),
            'packages' => Package::where('is_active', true)->orderBy('price')->get(),
        ]);
    }

    public function docs(Request $request): View
    {
        return view('docs', ['device' => $request->user()->devices()->first()]);
    }
}
