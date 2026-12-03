<?php

declare(strict_types=1);

namespace App\Modules\Services\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class IndexResultsRequest extends FormRequest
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
            'service' => ['sometimes', 'string', 'max:100'],
            'q' => ['sometimes', 'string', 'max:200'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
