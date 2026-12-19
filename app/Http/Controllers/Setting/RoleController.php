<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\UpdateRoleRequest;
use App\Services\Setting\RoleService;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(
        protected RoleService $roleService
    ) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            return $this->roleService->getDatatableData();
        }

        $permissions = Permission::orderBy('name')->get();
        // Group permissions by prefix (e.g., 'users.create' -> 'users')
        $groupedPermissions = $permissions->groupBy(function ($item) {
            return explode('.', $item->name)[0];
        });

        return view('setting.roles.index', compact('groupedPermissions'));
    }

    public function update(UpdateRoleRequest $request, Role $role)
    {
        try {
            $this->roleService->updateRole($role->id, $request->validated());
            return redirect()->route('setting.roles.index')->with('success', 'Role berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui role: ' . $e->getMessage());
        }
    }
}
