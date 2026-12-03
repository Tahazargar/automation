<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crawl_items', function (Blueprint $table): void {
            $table->id();
            $table->string('service_key')->index();
            $table->string('unique_key');
            $table->json('payload');
            $table->string('source_url', 2048)->nullable();
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at')->index();
            $table->foreignId('last_run_id')->nullable()->constrained('crawl_runs')->nullOnDelete();
            $table->timestamps();

            $table->unique(['service_key', 'unique_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crawl_items');
    }
};
