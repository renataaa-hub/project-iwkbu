<?php

namespace App\Services\Setting;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserService
{
    public function __construct(
        protected UserRepositoryInterface $userRepository
    ) {}

    public function getDatatableData(bool $onlyPending = false)
    {
        $query = $this->userRepository->getDatatableQuery()
            ->when($onlyPending, fn ($q) => $q->where('users.is_active', false));

        return datatables()->eloquent($query)
            ->addIndexColumn()
            ->addColumn('branch_name', function (User $user) {
                return $user->branch ? $user->branch->name : 'Pusat (Semua Cabang)';
            })
            ->addColumn('role_name', function (User $user) {
                return $user->roles->pluck('name')->map(function($role) {
                    return '<span class="badge bg-primary">'.\App\Enums\UserRole::labelFor($role).'</span>';
                })->implode(' ');
            })
            ->addColumn('action', function (User $user) {
                return view('setting.users._action', compact('user'))->render();
            })
            ->editColumn('is_active', function (User $user) {
                if ($user->is_active) {
                    return '<span class="badge bg-success">Aktif</span>';
                }
                return $user->last_login_at
                    ? '<span class="badge bg-danger">Nonaktif</span>'
                    : '<span class="badge bg-warning text-dark">Menunggu Aktivasi</span>';
            })
            ->rawColumns(['action', 'is_active', 'role_name'])
            ->make(true);
    }

    public function createUser(array $data): User
    {
        DB::beginTransaction();
        try {
            $data['is_active'] = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $data['password'] = Hash::make($data['password']);
            $roles = $this->canAssignRole() && !empty($data['roles']) ? $data['roles'] : [UserRole::PETUGAS->value];
            unset($data['roles']);

            $user = $this->userRepository->create($data);
            $user->assignRole($roles);
            
            DB::commit();
            return $user;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating user: ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateUser(int $id, array $data): User
    {
        DB::beginTransaction();
        try {
            $data['is_active'] = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $target = $this->userRepository->find($id);
            $this->ensureCanManage($target);

            if ($target->id === auth()->id() && !$data['is_active']) {
                throw new \Exception('Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }

            // Role hanya boleh diubah Super Admin; untuk user lain field role diabaikan
            $roles = $this->canAssignRole() ? ($data['roles'] ?? null) : null;
            unset($data['roles']);

            if (!empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }

            $user = $this->userRepository->update($id, $data);

            if ($roles) {
                $user->syncRoles($roles);
            }
            
            DB::commit();
            return $user;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating user: ' . $e->getMessage());
            throw $e;
        }
    }

    public function deleteUser(int $id): bool
    {
        DB::beginTransaction();
        try {
            // Check if user is deleting themselves
            if (auth()->id() === $id) {
                throw new \Exception("Anda tidak dapat menghapus akun Anda sendiri.");
            }
            $this->ensureCanManage($this->userRepository->find($id));

            $result = $this->userRepository->delete($id);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting user: ' . $e->getMessage());
            throw $e;
        }
    }

    public function activateUser(User $user): User
    {
        $this->ensureCanManage($user);
        $user->update(['is_active' => true]);

        return $user;
    }

    private function canAssignRole(): bool
    {
        return (bool) auth()->user()?->can('users.assign-role');
    }

    /**
     * Akun Super Admin hanya boleh diubah/dihapus oleh Super Admin.
     */
    private function ensureCanManage(User $target): void
    {
        if ($target->hasRole(UserRole::SUPER_ADMIN->value) && !$this->canAssignRole()) {
            throw new \Exception('Akun Super Admin hanya dapat diubah oleh Super Admin.');
        }
    }
}
