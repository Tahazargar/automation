<?php

declare(strict_types=1);

namespace App\Modules\Services\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['sometimes', 'boolean'],
            'schedule' => ['sometimes', 'nullable', 'string', 'max:120'],
            'driver' => ['sometimes', 'string', Rule::in(array_keys((array) config('crawler.drivers')))],
            'settings' => ['sometimes', 'array'],
        ];
    }
}
