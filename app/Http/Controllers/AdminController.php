<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function loginForm(): View
    {
        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $password = (string) $request->input('password');

        if (! hash_equals((string) config('yolka.admin_password'), $password)) {
            return back()->withErrors(['password' => 'Şifrə yanlışdır.']);
        }

        $request->session()->regenerate();
        $request->session()->put('yolka_admin', true);

        return redirect()->route('admin');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('yolka_admin');

        return redirect()->route('admin.login');
    }

    public function index(): View
    {
        return view('admin.index', [
            'pending' => Photo::query()->where('status', Photo::STATUS_PENDING)->orderBy('id')->get(),
            'approved' => Photo::query()->where('status', Photo::STATUS_APPROVED)->orderByDesc('id')->get(),
            'slots' => (int) config('yolka.slots'),
        ]);
    }

    public function approve(Photo $photo): RedirectResponse
    {
        $photo->placeOnTree();

        return back();
    }

    public function reject(Photo $photo): RedirectResponse
    {
        $photo->purge();

        return back();
    }

    public function resize(Request $request, Photo $photo): RedirectResponse
    {
        $data = $request->validate(['size' => ['required', 'integer', 'min:50', 'max:160']]);
        $photo->update(['size' => $data['size']]);

        return back();
    }

    public function clear(): RedirectResponse
    {
        Photo::query()->each(fn (Photo $photo) => $photo->purge());

        return back();
    }
}
