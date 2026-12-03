<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

enum NotificationChannel: string
{
    case Telegram = 'telegram';
    case Email = 'email';
}
