<?php

declare(strict_types=1);

namespace App\Modules\Auth\Data;

use App\Models\User;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

final class UserData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly ?CarbonImmutable $createdAt,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            createdAt: $user->created_at?->toImmutable(),
        );
    }
}
