<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Repositories;

use App\Modules\Crawler\Models\CrawlItem;
use Illuminate\Database\Eloquent\Builder;

final class CrawlItemFilter
{
    /**
     * @param  Builder<CrawlItem>  $query
     * @return Builder<CrawlItem>
     */
    public function apply(Builder $query, ?string $service, ?string $search): Builder
    {
        if ($service !== null && $service !== '') {
            $query->where('service_key', $service);
        }

        if ($search !== null && $search !== '') {
            $like = '%'.$search.'%';
            $query->where(function (Builder $builder) use ($like): void {
                $builder->where('unique_key', 'like', $like)
                    ->orWhere('source_url', 'like', $like);
            });
        }

        return $query;
    }
}
