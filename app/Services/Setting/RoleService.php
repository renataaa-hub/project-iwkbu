<?php

namespace App\Services\Setting;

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
                return ucfirst(str_replace('-', ' ', $role->name));
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    public function createRole(array $data): Role
    {
        DB::beginTransaction();
        try {
            $role = $this->roleRepository->create(['name' => $data['name'], 'guard_name' => 'web']);
            
            if (isset($data['permissions'])) {
                $role->syncPermissions($data['permissions']);
            }
            
            DB::commit();
            return $role;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating role: ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateRole(int $id, array $data): Role
    {
        DB::beginTransaction();
        try {
            $role = $this->roleRepository->update($id, ['name' => $data['name']]);
            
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

    public function deleteRole(int $id): bool
    {
        DB::beginTransaction();
        try {
            $role = $this->roleRepository->find($id);
            if ($role->name === 'super-admin') {
                throw new \Exception("Super Admin role tidak dapat dihapus.");
            }
            if ($role->users()->count() > 0) {
                throw new \Exception("Role tidak dapat dihapus karena masih digunakan oleh user.");
            }

            $result = $this->roleRepository->delete($id);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting role: ' . $e->getMessage());
            throw $e;
        }
    }
}
