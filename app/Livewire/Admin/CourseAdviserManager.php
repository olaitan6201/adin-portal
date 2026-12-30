<?php

namespace App\Livewire\Admin;

use App\Enums\MessageAlertEnum;
use App\Models\User;
use App\Services\Admin\AdminManagementService;
use DomainException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Programme Course Adviser Assignments')]
class CourseAdviserManager extends Component
{
    public ?int $user_id = null;
    public ?int $programme_id = null;
    public array $levels = [];
    public ?int $academic_session_id = null;
    public array $whatsapp_numbers = [''];

    public function mount(AdminManagementService $service): void
    {
        $this->academic_session_id = $service->getDefaultActiveSessionId();
    }

    public function updatedUserId($value): void
    {
        if (!$value) {
            $this->whatsapp_numbers = [''];
            return;
        }

        $phone = User::whereKey($value)->value('phone');
        $this->whatsapp_numbers = [$phone ? $this->normalizeWhatsAppNumber($phone) : ''];
    }

    public function addWhatsAppField(): void
    {
        if (count($this->whatsapp_numbers) < 3) {
            $this->whatsapp_numbers[] = '';
        }
    }

    public function removeWhatsAppField(int $index): void
    {
        if (count($this->whatsapp_numbers) > 1) {
            unset($this->whatsapp_numbers[$index]);
            $this->whatsapp_numbers = array_values($this->whatsapp_numbers);
        }
    }

    public function assign(AdminManagementService $service): void
    {
        $this->whatsapp_numbers = array_values(
            array_filter($this->whatsapp_numbers, fn($n) => trim((string)$n) !== '')
        );

        if (empty($this->whatsapp_numbers)) {
            $this->whatsapp_numbers = [''];
        }

        $this->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            //  'programme_id'        => ['required', 'integer', 'exists:programmes,id'],
            //   'levels'              => ['required', 'array', 'min:1'],
            //   'levels.*'            => ['integer', 'exists:levels,code'],
            'academic_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'whatsapp_numbers' => ['required', 'array', 'min:1', 'max:3'],
            'whatsapp_numbers.*' => ['required', 'string', 'min:10', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
        ], [
            'whatsapp_numbers.max' => 'You can assign a maximum of 3 WhatsApp numbers.',
            'whatsapp_numbers.*.required' => 'Please enter a valid WhatsApp number.',
            'whatsapp_numbers.*.regex' => 'WhatsApp number format is invalid.',
        ]);

        $normalizedNumbers = array_values(array_unique(
            array_map(fn($num) => $this->normalizeWhatsAppNumber($num), $this->whatsapp_numbers)
        ));

        try {
            $service->assignCourseAdviser(
                (int)$this->user_id, 1, [1],
                //    (int)$this->programme_id,
                //   array_map('intval', $this->levels),
                $this->academic_session_id ? (int)$this->academic_session_id : null,
                $normalizedNumbers
            );

            $this->reset(['levels', 'programme_id', 'user_id', 'whatsapp_numbers']);
            showMessageAlert('Course Adviser successfully assigned.', 3500, MessageAlertEnum::SUCCESS);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    public function remove(int $id, AdminManagementService $service): void
    {
        $service->removeCourseAdviser($id);
        showMessageAlert('Adviser assignment removed.', 3000, MessageAlertEnum::SUCCESS);
    }

    private function normalizeWhatsAppNumber(string $number): string
    {
        $digits = preg_replace('/[^0-9]/', '', $number);

        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = '234' . substr($digits, 1);
        }

        return $digits;
    }

    public function render(AdminManagementService $service)
    {
        $data = $service->getCourseAdviserScreenData();

        return view('livewire.admin.course-adviser-manager', [
            'staffUsers' => $data['staffUsers'],
            'programmes' => $data['programmes'],
            'sessions' => $data['sessions'],
            'availableLevels' => $data['levels'],
            'assignments' => $data['assignments'],
        ])->layout('layouts.admin');
    }
}
