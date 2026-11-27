<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', [
            'users' => User::orderBy('role')->orderBy('name')->get(), // owner dulu, lalu karyawan
        ]);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', 'in:owner,staff']]);

        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat mengubah peran akun Anda sendiri.');
        }

        if ($user->role === 'owner' && $data['role'] === 'staff' && ! $this->otherActiveOwnerExists($user)) {
            return back()->with('error', 'Harus tersisa minimal satu pemilik yang aktif.');
        }

        $user->forceFill(['role' => $data['role']])->save();

        return back()->with('success', "{$user->name} sekarang berperan sebagai ".($data['role'] === 'owner' ? 'pemilik' : 'karyawan').'.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($user->is_active && $user->role === 'owner' && ! $this->otherActiveOwnerExists($user)) {
            return back()->with('error', 'Harus tersisa minimal satu pemilik yang aktif.');
        }

        $user->forceFill(['is_active' => ! $user->is_active])->save();

        return back()->with('success', $user->is_active ? "Akun {$user->name} diaktifkan kembali." : "Akun {$user->name} dinonaktifkan.");
    }

    private function otherActiveOwnerExists(User $except): bool
    {
        return User::where('role', 'owner')->where('is_active', true)->whereKeyNot($except->getKey())->exists();
    }
}
