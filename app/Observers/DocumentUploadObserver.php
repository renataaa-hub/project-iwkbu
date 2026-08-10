<?php

namespace App\Observers;

use App\Models\DocumentUpload;
use App\Services\AuditLog\AuditLogService;
use App\Enums\AuditAction;

class DocumentUploadObserver
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    public function created(DocumentUpload $documentUpload): void
    {
        $this->auditLogService->logModelChange(
            AuditAction::IMPORT,
            'Upload Dokumen Kendaraan',
            $documentUpload
        );
    }

    public function deleted(DocumentUpload $documentUpload): void
    {
        $this->auditLogService->logModelChange(
            AuditAction::DELETE,
            'Upload Dokumen Kendaraan',
            $documentUpload
        );
    }
}
