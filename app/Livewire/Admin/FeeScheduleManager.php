<?php

namespace App\Livewire\Admin;

use App\Enums\MessageAlertEnum;
use App\Services\Admin\AdminManagementService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Fee Schedule Configuration')]
class FeeScheduleManager extends Component
{
    public ?int $editingId = null;
    public ?int $academic_session_id = null;
    public string $programme_id = '';
    public string $payment_type = 'school_fees';
    public string $payment_plan = 'full_100';
    public string $amount = '';
    public bool $is_active = true;

    public function mount(AdminManagementService $service): void
    {
        $this->academic_session_id = $service->getDefaultActiveSessionId();
    }

    public function edit(int $feeId, AdminManagementService $service): void
    {
        $data = $service->getFeeScheduleForEdit($feeId);

        $this->editingId = $data['id'];
        $this->academic_session_id = $data['academic_session_id'];
        $this->programme_id = $data['programme_id'];
        $this->payment_type = $data['payment_type'];
        $this->payment_plan = $data['payment_plan'];
        $this->amount = $data['amount'];
        $this->is_active = $data['is_active'];
    }

    public function save(AdminManagementService $service): void
    {
        $this->validate([
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'payment_type' => ['required', 'string'],
            'payment_plan' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $service->saveFeeSchedule($this->editingId, [
            'academic_session_id' => $this->academic_session_id,
            'programme_id' => $this->programme_id ?: null,
            'payment_type' => $this->payment_type,
            'payment_plan' => $this->payment_plan,
            'amount' => $this->amount,
            'is_active' => $this->is_active,
        ]);

        $this->reset(['editingId', 'programme_id', 'amount']);
        showMessageAlert('Fee schedule updated.', 3500, MessageAlertEnum::SUCCESS);
    }

    public function render(AdminManagementService $service)
    {
        return view(
            'livewire.admin.fee-schedule-manager',
            $service->getFeeSchedulesScreenData()
        );
    }
}
