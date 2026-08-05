<?php

namespace App\Services\AuditLog;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Service untuk mencatat audit log.
 *
 * Digunakan oleh Observer dan Controller untuk mencatat seluruh aktivitas.
 * Tidak melalui Repository karena audit log hanya perlu write dan read,
 * tidak perlu operasi CRUD lengkap.
 */
class AuditLogService
{
    /**
     * Catat aktivitas.
     */
    public function log(
        AuditAction $action,
        string $module,
        ?string $description = null,
        ?Model $model = null,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): AuditLog {
        return AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'module' => $module,
            'model_type' => $model ? get_class($model) : null,
            'model_id' => $model?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'description' => $description,
            'created_at' => now(),
        ]);
    }

    /**
     * Catat perubahan model (create/update/delete).
     */
    public function logModelChange(
        AuditAction $action,
        string $module,
        Model $model,
        ?array $oldValues = null,
    ): AuditLog {
        $newValues = $action === AuditAction::DELETE ? null : $model->toArray();

        $description = match ($action) {
            AuditAction::CREATE => "Menambahkan data {$module}",
            AuditAction::UPDATE => "Mengubah data {$module}",
            AuditAction::DELETE => "Menghapus data {$module}",
            default => $action->label(),
        };

        return $this->log($action, $module, $description, $model, $oldValues, $newValues);
    }

    /**
     * Catat aktivitas login.
     */
    public function logLogin(): AuditLog
    {
        return $this->log(
            AuditAction::LOGIN,
            'auth',
            'User login ke sistem',
        );
    }

    /**
     * Catat aktivitas logout.
     */
    public function logLogout(): AuditLog
    {
        return $this->log(
            AuditAction::LOGOUT,
            'auth',
            'User logout dari sistem',
        );
    }
}
