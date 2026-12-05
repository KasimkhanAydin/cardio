<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * protocols — «карточка» протокола (один протокол = одна карточка, даже если он есть на нескольких сайтах).
     * protocol_versions — конкретные документы из источников: каждая редакция и каждый сайт отдельно.
     */
    public function up(): void
    {
        Schema::create('protocols', function (Blueprint $table) {
            $table->id();
            $table->string('title', 500);
            $table->string('slug')->unique();
            // Название без регистра, кавычек и знаков — для склейки дублей между источниками.
            $table->string('normalized_title', 500)->index();
            $table->string('type', 30)->default('other');        // App\Enums\ProtocolType
            $table->string('age_group', 10)->default('unknown'); // App\Enums\AgeGroup
            $table->string('status', 20)->default('active');     // App\Enums\ProtocolStatus
            $table->foreignId('nosology_group_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('year')->nullable();
            $table->date('approved_at')->nullable();
            $table->string('okk_number')->nullable();            // № протокола заседания ОКК
            // Текущая (самая свежая) версия. Без внешнего ключа, чтобы не было циклической зависимости таблиц.
            $table->unsignedBigInteger('current_version_id')->nullable()->index();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'year']);
        });

        Schema::create('protocol_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_id')->constrained()->cascadeOnDelete();
            $table->string('title', 500);                 // название так, как оно написано в источнике
            $table->text('source_url');                   // ссылка на документ (PDF или страницу)
            $table->text('source_page_url')->nullable();  // страница, где ссылка была найдена
            $table->string('file_path')->nullable();      // копия файла в storage
            $table->string('mime_type', 100)->nullable();
            $table->char('content_hash', 64)->index();    // SHA-256 содержимого
            $table->longText('text')->nullable();         // извлечённый текст для поиска и показа
            $table->unsignedSmallInteger('year')->nullable();
            $table->date('approved_at')->nullable();
            $table->string('okk_number')->nullable();
            $table->timestamp('fetched_at');
            $table->timestamps();

            $table->unique(['protocol_id', 'source_id', 'content_hash']);
        });

        Schema::create('icd_code_protocol', function (Blueprint $table) {
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->foreignId('icd_code_id')->constrained()->cascadeOnDelete();
            $table->primary(['protocol_id', 'icd_code_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('icd_code_protocol');
        Schema::dropIfExists('protocol_versions');
        Schema::dropIfExists('protocols');
    }
};
