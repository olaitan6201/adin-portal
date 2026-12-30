<?php

use App\Enums\MessageAlertEnum;
use App\Enums\MessageAlertPositionEnum;
use Jantinnerezo\LivewireAlert\Facades\LivewireAlert;

if (! function_exists('showMessageAlert')) {
    function showMessageAlert(
        string $message,
        int $timer = 3500,
        MessageAlertEnum $type = MessageAlertEnum::INFO,
        MessageAlertPositionEnum $position = MessageAlertPositionEnum::TOP_END,
        array $options = [],
        string $onConfirm = ''
    ): void {
        if (app()->runningUnitTests()) {
            return;
        }

        $alertType = $type->value;

        $alert = LivewireAlert::title(ucfirst($alertType))
            ->text($message)
            ->$alertType()
            ->position($position->value)
            ->timer($timer)
            ->withOptions($options)
            ->asToast();

        if ($onConfirm !== '') {
            $alert->onConfirm($onConfirm);
        }

        $alert->show();
    }
}
