<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Models\SatuanKerja;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(): View
    {
        $users = User::with('satuanKerja', 'wilayah')->orderBy('name')->get();
        $satuanKerjaOptions = SatuanKerja::orderBy('nama_satker')->get();
        $wilayahOptions = Wilayah::orderBy('nama_wilayah')->get();

        return view('pengaturan.index', compact('users', 'satuanKerjaOptions', 'wilayahOptions'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);

        User::create($data);

        return back()->with('status', 'Pengguna baru berhasil ditambahkan.');
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $user->update(['role' => $request->validated()['role']]);

        return back()->with('status', "Role {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if(auth()->id() === $user->id, 403, 'Tidak dapat menghapus akun sendiri.');

        $user->delete();

        return back()->with('status', 'Pengguna berhasil dihapus.');
    }
}
