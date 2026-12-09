<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\CreateNewUser;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminRegisterController extends Controller
{
    /**
     * Display the admin-only registration form.
     */
    public function create(): View
    {
        return view('pages::auth.register');
    }

    /**
     * Register a new administrator account on behalf of the signed-in admin.
     */
    public function store(Request $request, CreateNewUser $creator): RedirectResponse
    {
        /** @var array<string, string> $input */
        $input = $request->only(['name', 'email', 'password', 'password_confirmation']);

        $user = $creator->create($input);
        $user->forceFill([
            'is_admin' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        return redirect()
            ->route('register')
            ->with('status', __('Akun admin :email berhasil didaftarkan.', ['email' => $user->email]));
    }
}
