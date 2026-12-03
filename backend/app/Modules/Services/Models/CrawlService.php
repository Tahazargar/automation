<?php

declare(strict_types=1);

namespace App\Modules\Services\Models;

use App\Modules\Crawler\Data\CrawlServiceConfig;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string $driver
 * @property string|null $schedule
 * @property bool $enabled
 * @property array<string, mixed>|null $settings
 * @property CarbonImmutable|null $last_synced_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['key', 'name', 'driver', 'schedule', 'enabled', 'settings', 'last_synced_at'])]
class CrawlService extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'bool',
            'settings' => 'array',
            'last_synced_at' => 'immutable_datetime',
        ];
    }

    public function config(): CrawlServiceConfig
    {
        return new CrawlServiceConfig(
            key: $this->key,
            driver: $this->driver,
            settings: is_array($this->settings) ? $this->settings : [],
        );
    }
}
