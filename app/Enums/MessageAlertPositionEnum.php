<?php

namespace App\Enums;

enum MessageAlertPositionEnum: string
{
    case TOP       = 'top';
    case TOP_START = 'top-start';
    case TOP_END   = 'top-end';
    case CENTER    = 'center';
    case BOTTOM    = 'bottom';
}
