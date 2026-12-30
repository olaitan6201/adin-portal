<?php

namespace App\Traits;

use App\Services\Audit\AuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * @mixin Model
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            if (AuditLogService::isModelAuditingSuppressed()) {
                return;
            }

            $newValues = $model->filterAuditableAttributes($model->getAttributes());
            if (empty($newValues)) {
                return;
            }

            app(AuditLogService::class)->record(
                module: $model->getAuditModule(),
                action: $model->getAuditActionPrefix() . '.created',
                description: $model->getAuditDescription('created'),
                auditable: $model,
                oldValues: null,
                newValues: $newValues
            );
        });

        static::updated(function (Model $model) {
            if (AuditLogService::isModelAuditingSuppressed()) {
                return;
            }

            $dirty = $model->filterAuditableAttributes($model->getChanges());
            if (empty($dirty)) {
                return;
            }

            $oldValues = [];
            foreach (array_keys($dirty) as $key) {
                $oldValues[$key] = $model->getOriginal($key);
            }

            app(AuditLogService::class)->record(
                module: $model->getAuditModule(),
                action: $model->getAuditActionPrefix() . '.updated',
                description: $model->getAuditDescription('updated'),
                auditable: $model,
                oldValues: $oldValues,
                newValues: $dirty
            );
        });

        static::deleted(function (Model $model) {
            if (AuditLogService::isModelAuditingSuppressed()) {
                return;
            }

            app(AuditLogService::class)->record(
                module: $model->getAuditModule(),
                action: $model->getAuditActionPrefix() . '.deleted',
                description: $model->getAuditDescription('deleted'),
                auditable: $model,
                oldValues: $model->filterAuditableAttributes($model->getOriginal()),
                newValues: null
            );
        });
    }

    protected function filterAuditableAttributes(array $attributes): array
    {
        $excluded = array_merge(
            ['password', 'remember_token', 'updated_at', 'created_at'],
            property_exists($this, 'auditExclude') ? $this->auditExclude : []
        );

        return Arr::except($attributes, $excluded);
    }

    public function getAuditModule(): string
    {
        if (property_exists($this, 'auditModule')) {
            return $this->auditModule;
        }

        return match (class_basename($this)) {
            'Application', 'ApplicationDocument' => 'admissions',
            'ApplicationClearance' => 'clearance',
            'Course', 'Programme', 'Level', 'Cohort' => 'curriculum',
            'Payment' => 'finance',
            default => 'portal',
        };
    }

    public function getAuditActionPrefix(): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', class_basename($this)));
    }

    public function getAuditDescription(string $event): string
    {
        $label = class_basename($this);
        $identifier = $this->application_number
            ?? $this->code
            ?? $this->reference
            ?? $this->name
            ?? "#{$this->getKey()}";

        return "{$label} ({$identifier}) was {$event}.";
    }
}
