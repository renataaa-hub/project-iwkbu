<?php

namespace App\Repositories\Contracts;

use App\Models\DocumentUpload;
use Illuminate\Database\Eloquent\Builder;

interface DocumentUploadRepositoryContract extends BaseRepositoryInterface
{
    public function getDatatableQuery(): Builder;
    public function getWithRows(int $id): ?DocumentUpload;
    public function getRowsQuery(int $documentUploadId): Builder;
}
