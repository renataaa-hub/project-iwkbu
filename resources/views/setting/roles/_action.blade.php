<div class="d-flex justify-content-center" style="gap: 10px;">
    @can('roles.edit')
        @if($role->name !== 'super-admin' || auth()->user()->hasRole('super-admin'))
        <button type="button" class="btn btn-sm btn-info text-white" onclick='editRole(@json($role->only(["id", "name"]) + ["label" => \App\Enums\UserRole::labelFor($role->name)]), @json($role->permissions->pluck("name")->toArray()))' title="Edit Role">
            <i class="fas fa-edit"></i>
        </button>
        @endif
    @endcan

</div>
