<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    public function getDatatableQuery(): Builder
    {
        return $this->model->newQuery()
            ->with(['branch:id,name', 'roles'])
            ->select('users.*');
    }
}
