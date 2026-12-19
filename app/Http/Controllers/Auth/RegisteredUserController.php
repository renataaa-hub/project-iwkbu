<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Pendaftaran mandiri petugas. Akun baru selalu ber-role Petugas dan nonaktif
 * sampai diaktifkan Super Admin di menu Manajemen User.
 */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        $branches = Branch::active()->orderBy('name')->get(['id', 'name']);

        return view('auth.register', compact('branches'));
    }

    public function store(Request $request): RedirectResponse
    {
        // Honeypot terisi: kemungkinan bot, pura-pura berhasil tanpa membuat akun
        if (filled($request->input('website'))) {
            return redirect()->route('login')->with('status', $this->pendingMessage());
        }

        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100', "regex:/^[\\pL\\s.,'-]+$/u"],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'name.regex' => 'Nama lengkap hanya boleh berisi huruf, spasi, titik, koma, apostrof, atau tanda hubung.',
            'branch_id.required' => 'Pilih asal loket / cabang.',
            'branch_id.exists' => 'Loket / cabang tidak valid.',
        ], [
            'name' => 'nama lengkap',
            'branch_id' => 'asal loket / cabang',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => trim(preg_replace('/\s+/', ' ', $data['name'])),
                'email' => $data['email'],
                'branch_id' => $data['branch_id'],
                'password' => Hash::make($data['password']),
                'is_active' => false,
            ]);
            $user->assignRole(UserRole::PETUGAS->value);

            return $user;
        });

        event(new Registered($user));

        return redirect()->route('login')->with('status', $this->pendingMessage());
    }

    private function pendingMessage(): string
    {
        return 'Pendaftaran berhasil. Akun Anda akan aktif setelah disetujui Super Admin.';
    }
}
