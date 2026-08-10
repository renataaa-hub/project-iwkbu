<?php

namespace App\Repositories\Eloquent;

use App\Models\DocumentUpload;
use App\Models\DocumentUploadRow;
use App\Repositories\Contracts\DocumentUploadRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class DocumentUploadRepository extends BaseRepository implements DocumentUploadRepositoryContract
{
    public function __construct(DocumentUpload $model)
    {
        parent::__construct($model);
    }

    public function getDatatableQuery(): Builder
    {
        return $this->model->newQuery()
            ->with('user')
            ->select('document_uploads.*');
    }

    public function getWithRows(int $id): ?DocumentUpload
    {
        return $this->model->with('rows')->find($id);
    }

    public function getRowsQuery(int $documentUploadId): Builder
    {
        return DocumentUploadRow::query()
            ->where('document_upload_id', $documentUploadId)
            ->orderBy('row_number');
    }
}
