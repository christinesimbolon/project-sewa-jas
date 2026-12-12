<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PinController extends Controller
{
    public function verify(): View|RedirectResponse
    {
        if (! auth()->check() || ! auth()->user()->isAdmin()) {
            return redirect()->route('login');
        }

        if (session()->get('admin_pin_verified')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.pin.verify');
    }

    public function verifyPost(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pin' => ['required'],
        ], [
            'pin.required' => 'PIN wajib diisi.',
        ]);

        $pin = (string) config('sewajas.admin_pin');

        if ($pin === '' || ! hash_equals($pin, (string) $data['pin'])) {
            return back()->with('error', 'PIN salah. Coba lagi.');
        }

        $request->session()->put('admin_pin_verified', true);

        return redirect()->intended(route('admin.dashboard'));
    }
}
