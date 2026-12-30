<?php

namespace App\Livewire\Admin;

use App\Services\Audit\AuditLogService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('System Audit Trail')]
class AuditLogViewer extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $module = '';

    #[Url(except: '')]
    public string $action = '';

    #[Url(except: '')]
    public string $dateFrom = '';

    #[Url(except: '')]
    public string $dateTo = '';

    public ?array $selectedLog = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingModule(): void
    {
        $this->resetPage();
    }

    public function updatingAction(): void
    {
        $this->resetPage();
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'module', 'action', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function inspectLog(int $logId, AuditLogService $service): void
    {
        $log = $service->getLogDetails($logId);

        if (!$log) {
            return;
        }

        $oldValues = $log->old_values ?? [];
        $newValues = $log->new_values ?? [];
        $allKeys = array_values(array_unique(array_merge(array_keys($oldValues), array_keys($newValues))));

        $diffRows = [];
        foreach ($allKeys as $key) {
            $diffRows[] = [
                'field' => $key,
                'old' => $this->formatDiffValue($oldValues[$key] ?? null),
                'new' => $this->formatDiffValue($newValues[$key] ?? null),
            ];
        }

        $this->selectedLog = [
            'id' => $log->id,
            'module' => strtoupper($log->module),
            'action' => $log->action,
            'description' => $log->description,
            'actor_name' => $log->actor_name ?? 'System',
            'actor_role' => $log->actor_role ?? 'Automated',
            'actor_email' => $log->actor?->email,
            'auditable_type' => $log->auditable_type ? class_basename($log->auditable_type) : null,
            'auditable_id' => $log->auditable_id,
            'ip_address' => $log->ip_address,
            'user_agent' => $log->user_agent,
            'created_at' => $log->created_at?->format('d M Y, h:i:s A'),
            'diff_rows' => $diffRows,
            'old_json' => !empty($oldValues) ? json_encode($oldValues, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : null,
            'new_json' => !empty($newValues) ? json_encode($newValues, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : null,
        ];
    }

    public function closeDrawer(): void
    {
        $this->selectedLog = null;
    }

    private function formatDiffValue(mixed $value): string
    {
        if (is_null($value)) {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_SLASHES);
        }

        return (string)$value;
    }

    public function render(AuditLogService $service)
    {
        $logs = $service->getPaginatedLogs([
            'search' => $this->search,
            'module' => $this->module,
            'action' => $this->action,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
        ], 25);

        return view('livewire.admin.audit-log-viewer', [
            'logs' => $logs,
            'modules' => $service->getModules(),
        ]);
    }
}
