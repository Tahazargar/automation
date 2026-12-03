<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Models\User;
use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\Notifications\Enums\NotificationChannel;
use App\Modules\Notifications\Mail\NotificationMail;
use App\Modules\Notifications\Models\UserNotificationSetting;
use App\Support\Api\ApiErrorCode;
use App\Support\Exceptions\ApiException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Delivers crawl-run notifications to every user with an enabled channel.
 *
 * The crawler engine stays service-agnostic: it only emits a CrawlRunFinished
 * event, and this module decides how (and to whom) to notify.
 */
final class CrawlRunNotifier
{
    public function __construct(private readonly TelegramClient $telegram) {}

    public function notify(CrawlRun $run): void
    {
        $heading = 'نتایج جدید خزش: '.$run->service_name;
        $lines = [
            'اجرا #'.$run->id.' به پایان رسید.',
            'نتایج جدید: '.$run->items_new,
            'مجموع یافته‌ها: '.$run->items_found,
            'به‌روزرسانی‌شده: '.$run->items_updated,
        ];

        $settings = UserNotificationSetting::query()
            ->where('enabled', true)
            ->with('user')
            ->get();

        foreach ($settings as $setting) {
            $user = $setting->user;

            if ($user === null) {
                continue;
            }

            $this->deliver($setting, $user, $heading, $lines);
        }
    }

    public function sendTest(User $user): void
    {
        $heading = 'پیام آزمایشی اعلان‌ها';
        $lines = ['این یک پیام آزمایشی از پلتفرم خزش است. تنظیمات شما درست کار می‌کند.'];

        $settings = UserNotificationSetting::query()
            ->where('user_id', $user->getKey())
            ->where('enabled', true)
            ->get();

        if ($settings->isEmpty()) {
            throw new ApiException(
                'هیچ کانال اعلانی فعالی برای ارسال آزمایشی وجود ندارد.',
                ApiErrorCode::Conflict,
                409,
            );
        }

        $delivered = 0;
        foreach ($settings as $setting) {
            if ($this->deliver($setting, $user, $heading, $lines)) {
                $delivered++;
            }
        }

        if ($delivered === 0) {
            throw new ApiException(
                'ارسال پیام آزمایشی ناموفق بود. تنظیمات کانال را بررسی کنید.',
                ApiErrorCode::BadRequest,
                400,
            );
        }
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function deliver(
        UserNotificationSetting $setting,
        User $user,
        string $heading,
        array $lines,
    ): bool {
        try {
            if ($setting->channel === NotificationChannel::Telegram) {
                $chatId = $setting->telegram_chat_id ?: (string) config('services.telegram.chat_id');

                if ($chatId === '') {
                    return false;
                }

                $this->telegram->sendMessage($chatId, $heading."\n".implode("\n", $lines));

                return true;
            }

            Mail::to($user->email)->send(
                new NotificationMail($heading, $heading, $lines),
            );

            return true;
        } catch (Throwable $exception) {
            Log::warning('Notification delivery failed.', [
                'channel' => $setting->channel->value,
                'user_id' => $user->getKey(),
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
