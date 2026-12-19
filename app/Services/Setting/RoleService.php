<?php

namespace App\Services\Setting;

use App\Enums\UserRole;
use App\Repositories\Contracts\RoleRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class RoleService
{
    public function __construct(
        protected RoleRepositoryInterface $roleRepository
    ) {}

    public function getDatatableData()
    {
        $query = $this->roleRepository->getDatatableQuery();

        return datatables()->eloquent($query)
            ->addIndexColumn()
            ->addColumn('action', function (Role $role) {
                return view('setting.roles._action', compact('role'))->render();
            })
            ->addColumn('users_count', function (Role $role) {
                return $role->users_count ?? $role->users()->count();
            })
            ->editColumn('name', function (Role $role) {
                return UserRole::labelFor($role->name);
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    public function updateRole(int $id, array $data): Role
    {
        DB::beginTransaction();
        try {
            // Nama role tetap (lihat App\Enums\UserRole); hanya permission yang diperbarui
            $role = $this->roleRepository->find($id);

            if (isset($data['permissions'])) {
                $role->syncPermissions($data['permissions']);
            } else {
                $role->syncPermissions([]); // Clear permissions if none selected
            }
            
            DB::commit();
            return $role;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating role: ' . $e->getMessage());
            throw $e;
        }
    }
}
