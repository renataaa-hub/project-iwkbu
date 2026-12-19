<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\StoreUserRequest;
use App\Http\Requests\Setting\UpdateUserRequest;
use App\Models\Branch;
use App\Models\User;
use App\Services\Setting\UserService;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {}

    public function index(Request $request)
    {
        $onlyPending = $request->query('status') === 'pending';

        if ($request->ajax()) {
            return $this->userService->getDatatableData($onlyPending);
        }

        $pendingCount = User::where('is_active', false)->count();

        $branches = Branch::active()->orderBy('name')->get();
        $roles = Role::whereIn('name', \App\Enums\UserRole::names())->get()
            ->sortBy(fn (Role $role) => array_search($role->name, \App\Enums\UserRole::names()))
            ->values();
        
        return view('setting.users.index', compact('branches', 'roles', 'pendingCount', 'onlyPending'));
    }

    public function store(StoreUserRequest $request)
    {
        try {
            $this->userService->createUser($request->validated());
            return redirect()->route('setting.users.index')->with('success', 'User berhasil ditambahkan.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal menambahkan user: ' . $e->getMessage());
        }
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        try {
            $this->userService->updateUser($user->id, $request->validated());
            return redirect()->route('setting.users.index')->with('success', 'User berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui user: ' . $e->getMessage());
        }
    }

    public function activate(User $user)
    {
        try {
            $this->userService->activateUser($user);
            return redirect()->back()->with('success', "Akun {$user->name} diaktifkan.");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengaktifkan user: ' . $e->getMessage());
        }
    }

    public function destroy(User $user)
    {
        try {
            $this->userService->deleteUser($user->id);
            return redirect()->route('setting.users.index')->with('success', 'User berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus user: ' . $e->getMessage());
        }
    }
}
