<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Resources;

use App\Modules\Notifications\Data\NotificationSettingData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property NotificationSettingData $resource
 */
final class NotificationSettingResource extends JsonResource
{
    public function __construct(NotificationSettingData $resource)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'channel' => $this->resource->channel,
            'enabled' => $this->resource->enabled,
            'telegram_chat_id' => $this->resource->telegramChatId,
        ];
    }
}
