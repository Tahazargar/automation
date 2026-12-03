<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Notifications\Data\NotificationSettingData;
use App\Modules\Notifications\Enums\NotificationChannel;
use App\Modules\Notifications\Http\Requests\UpdateNotificationSettingsRequest;
use App\Modules\Notifications\Http\Resources\NotificationSettingResource;
use App\Modules\Notifications\Models\UserNotificationSetting;
use App\Modules\Notifications\Services\CrawlRunNotifier;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class NotificationSettingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->present($user);
    }

    public function update(UpdateNotificationSettingsRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array<int, array{channel: string, enabled: bool, telegram_chat_id?: string|null}> $settings */
        $settings = $request->validated('settings');

        foreach ($settings as $row) {
            UserNotificationSetting::query()->updateOrCreate(
                [
                    'user_id' => $user->getKey(),
                    'channel' => NotificationChannel::from($row['channel']),
                ],
                [
                    'enabled' => (bool) $row['enabled'],
                    'telegram_chat_id' => $row['telegram_chat_id'] ?? null,
                ],
            );
        }

        return $this->present($user, 'Notification settings updated.');
    }

    public function test(Request $request, CrawlRunNotifier $notifier): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $notifier->sendTest($user);

        return ApiResponse::success(null, 'Test notification sent.');
    }

    private function present(User $user, ?string $message = null): JsonResponse
    {
        $data = [];
        foreach (NotificationChannel::cases() as $channel) {
            $setting = $this->findSetting($user, $channel);

            $data[] = new NotificationSettingData(
                channel: $channel->value,
                enabled: $setting->enabled ?? false,
                telegramChatId: $setting?->telegram_chat_id,
            );
        }

        return ApiResponse::success(
            NotificationSettingResource::collection($data),
            $message,
        );
    }

    private function findSetting(User $user, NotificationChannel $channel): ?UserNotificationSetting
    {
        return UserNotificationSetting::query()
            ->where('user_id', $user->getKey())
            ->where('channel', $channel->value)
            ->first();
    }
}
