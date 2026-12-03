<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Data;

use App\Modules\Notifications\Models\UserNotificationSetting;
use Spatie\LaravelData\Data;

final class NotificationSettingData extends Data
{
    public function __construct(
        public readonly string $channel,
        public readonly bool $enabled,
        public readonly ?string $telegramChatId,
    ) {}

    public static function fromModel(UserNotificationSetting $setting): self
    {
        return new self(
            channel: $setting->channel->value,
            enabled: $setting->enabled,
            telegramChatId: $setting->telegram_chat_id,
        );
    }
}
