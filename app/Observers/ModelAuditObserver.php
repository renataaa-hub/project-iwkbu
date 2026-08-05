<?php

namespace App\Observers;

use App\Enums\AuditAction;
use App\Services\AuditLog\AuditLogService;
use Illuminate\Database\Eloquent\Model;

/**
 * Global Observer untuk mencatat Audit Log secara otomatis
 * pada setiap event create, update, dan delete di model.
 */
class ModelAuditObserver
{
    protected AuditLogService $auditService;

    public function __construct(AuditLogService $auditService)
    {
        $this->auditService = $auditService;
    }

    /**
     * Tentukan nama modul dari class name model
     */
    protected function getModuleName(Model $model): string
    {
        $class = class_basename($model);
        // e.g. BillingItem -> billing_item
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $class));
    }

    public function created(Model $model): void
    {
        // Hindari infinite loop jika model adalah AuditLog atau Notification
        if ($model instanceof \App\Models\AuditLog || $model instanceof \App\Models\Notification) {
            return;
        }

        $this->auditService->logModelChange(
            AuditAction::CREATE,
            $this->getModuleName($model),
            $model,
            null
        );
    }

    public function updated(Model $model): void
    {
        if ($model instanceof \App\Models\AuditLog || $model instanceof \App\Models\Notification) {
            return;
        }

        // Ambil data lama sebelum diubah, hanya field yang berubah
        $oldValues = collect($model->getDirty())->mapWithKeys(function ($value, $key) use ($model) {
            return [$key => $model->getOriginal($key)];
        })->toArray();

        // Jika tidak ada perubahan berarti, tidak usah dicatat
        if (empty($oldValues)) {
            return;
        }

        // Jangan catat jika yang berubah hanya updated_at atau remember_token
        $keys = array_keys($oldValues);
        if (count($keys) === 1 && in_array($keys[0], ['updated_at', 'remember_token'])) {
            return;
        }

        $this->auditService->logModelChange(
            AuditAction::UPDATE,
            $this->getModuleName($model),
            $model,
            $oldValues
        );
    }

    public function deleted(Model $model): void
    {
        if ($model instanceof \App\Models\AuditLog || $model instanceof \App\Models\Notification) {
            return;
        }

        $this->auditService->logModelChange(
            AuditAction::DELETE,
            $this->getModuleName($model),
            $model,
            $model->toArray()
        );
    }
}
