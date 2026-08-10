<?php

namespace App\DTOs\Import;

use App\Enums\DocumentUploadStatus;

class DocumentUploadDTO
{
    public function __construct(
        public readonly int $user_id,
        public readonly string $original_filename,
        public readonly string $stored_filename,
        public readonly string $file_path,
        public readonly int $file_size,
        public readonly DocumentUploadStatus $status = DocumentUploadStatus::PENDING,
        public readonly int $total_rows = 0,
        public readonly ?string $error_message = null,
    ) {}

    public function toArray(): array
    {
        return [
            'user_id' => $this->user_id,
            'original_filename' => $this->original_filename,
            'stored_filename' => $this->stored_filename,
            'file_path' => $this->file_path,
            'file_size' => $this->file_size,
            'status' => $this->status->value,
            'total_rows' => $this->total_rows,
            'error_message' => $this->error_message,
        ];
    }
}
