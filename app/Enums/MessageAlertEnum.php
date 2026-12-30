<?php

namespace App\Enums;

enum MessageAlertEnum: string
{
    case SUCCESS = 'success';
    case ERROR   = 'error';
    case WARNING = 'warning';
    case INFO    = 'info';
}

