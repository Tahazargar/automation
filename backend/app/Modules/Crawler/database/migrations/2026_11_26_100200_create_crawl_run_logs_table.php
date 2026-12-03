<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crawl_run_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('crawl_run_id')->constrained('crawl_runs')->cascadeOnDelete();
            $table->string('level', 20);
            $table->text('message');
            $table->json('context')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crawl_run_logs');
    }
};
