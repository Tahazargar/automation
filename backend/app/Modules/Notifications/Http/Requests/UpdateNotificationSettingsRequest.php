<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Requests;

use App\Modules\Notifications\Enums\NotificationChannel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'settings' => ['required', 'array', 'min:1'],
            'settings.*.channel' => ['required', 'string', Rule::enum(NotificationChannel::class)],
            'settings.*.enabled' => ['required', 'boolean'],
            'settings.*.telegram_chat_id' => ['nullable', 'string', 'max:64'],
        ];
    }
}
