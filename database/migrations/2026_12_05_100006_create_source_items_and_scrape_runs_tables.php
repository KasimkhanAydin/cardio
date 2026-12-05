<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * source_items — каждая ссылка, найденная на сайте-источнике. Нужна, чтобы:
     *   - не скачивать документ повторно, если он не изменился (сравнение хэша);
     *   - заметить, что документ пропал с сайта.
     * scrape_runs — журнал запусков сбора (для мониторинга и оповещений).
     */
    public function up(): void
    {
        Schema::create('source_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained()->cascadeOnDelete();
            $table->string('external_key', 500);          // устойчивый ключ документа в источнике (обычно URL)
            $table->text('url');
            $table->text('title')->nullable();
            $table->nullableMorphs('item');               // Protocol или LegalAct, к которому привязан документ
            $table->string('status', 20)->default('ok');  // App\Enums\SourceItemStatus
            $table->char('content_hash', 64)->nullable();
            $table->text('error')->nullable();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('last_fetched_at')->nullable();
            $table->timestamps();

            $table->unique(['source_id', 'external_key']);
            $table->index(['source_id', 'status']);
        });

        Schema::create('scrape_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('running'); // App\Enums\ScrapeRunStatus
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('found')->default(0);
            $table->unsignedInteger('created')->default(0);
            $table->unsignedInteger('updated')->default(0);
            $table->unsignedInteger('unchanged')->default(0);
            $table->unsignedInteger('missing')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['source_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scrape_runs');
        Schema::dropIfExists('source_items');
    }
};
