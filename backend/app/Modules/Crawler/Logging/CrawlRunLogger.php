<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Logging;

use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\Crawler\Models\CrawlRunLog;
use Illuminate\Support\Facades\Log;

final class CrawlRunLogger
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function info(CrawlRun $run, string $message, array $context = []): void
    {
        $this->write($run, 'info', $message, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function warning(CrawlRun $run, string $message, array $context = []): void
    {
        $this->write($run, 'warning', $message, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function error(CrawlRun $run, string $message, array $context = []): void
    {
        $this->write($run, 'error', $message, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function write(CrawlRun $run, string $level, string $message, array $context): void
    {
        CrawlRunLog::query()->create([
            'crawl_run_id' => $run->id,
            'level' => $level,
            'message' => $message,
            'context' => $context,
            'created_at' => now(),
        ]);

        Log::log($level, "[crawl:{$run->id}] {$message}", $context + [
            'run_id' => $run->id,
            'service' => $run->service_key,
        ]);
    }
}
