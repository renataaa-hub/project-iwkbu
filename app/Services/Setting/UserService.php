<?php

namespace App\Services\Setting;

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

    public function getDatatableData()
    {
        $query = $this->userRepository->getDatatableQuery();

        return datatables()->eloquent($query)
            ->addIndexColumn()
            ->addColumn('branch_name', function (User $user) {
                return $user->branch ? $user->branch->name : 'Pusat (Semua Cabang)';
            })
            ->addColumn('role_name', function (User $user) {
                return $user->roles->pluck('name')->map(function($role) {
                    return '<span class="badge bg-primary">'.ucfirst(str_replace('-', ' ', $role)).'</span>';
                })->implode(' ');
            })
            ->addColumn('action', function (User $user) {
                return view('setting.users._action', compact('user'))->render();
            })
            ->editColumn('is_active', function (User $user) {
                if ($user->is_active) {
                    return '<span class="badge bg-success">Aktif</span>';
                }
                return '<span class="badge bg-danger">Nonaktif</span>';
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
            
            $user = $this->userRepository->create($data);
            
            if (isset($data['roles'])) {
                $user->assignRole($data['roles']);
            }
            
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
            
            if (!empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }

            $user = $this->userRepository->update($id, $data);
            
            if (isset($data['roles'])) {
                $user->syncRoles($data['roles']);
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

            $result = $this->userRepository->delete($id);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting user: ' . $e->getMessage());
            throw $e;
        }
    }
}
