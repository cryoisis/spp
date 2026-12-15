<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\LoginIdentifier;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function tampilkan(): View
    {
        return view('auth.login');
    }

    public function masuk(LoginRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $this->cariPengguna($data['identifier']);

        if ($user === null || ! $user->aktif || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'identifier' => 'Identitas dan kata sandi tidak cocok. Periksa kembali data Anda.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route($user->berandaRoute()));
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('sukses', 'Anda telah keluar dari aplikasi.');
    }

    private function cariPengguna(string $identifier): ?User
    {
        $staf = User::query()
            ->where('username', $identifier)
            ->whereIn('role', ['bendahara', 'pimpinan'])
            ->first();

        if ($staf !== null) {
            return $staf;
        }

        return LoginIdentifier::query()
            ->where('identifier', $identifier)
            ->first()?->user;
    }
}
