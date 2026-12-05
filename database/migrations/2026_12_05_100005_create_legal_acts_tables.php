<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Нормативные правовые акты (приказы МЗ РК, стандарты, Кодекс о здоровье).
     */
    public function up(): void
    {
        Schema::create('legal_acts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained()->cascadeOnDelete();
            $table->string('title', 1000);
            $table->string('slug')->unique();
            $table->string('normalized_title', 1000)->index();
            $table->string('act_type', 20)->default('other');   // App\Enums\LegalActType
            $table->string('number')->nullable();               // номер приказа
            $table->date('adopted_at')->nullable();
            $table->string('status', 20)->default('unknown');   // App\Enums\LegalActStatus
            $table->date('amended_at')->nullable();             // дата последних изменений
            $table->string('external_id')->nullable();          // идентификатор в источнике (напр. на Әділет)
            $table->text('source_url');
            $table->longText('text')->nullable();
            $table->char('content_hash', 64)->nullable();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->unique(['source_id', 'external_id']);
            $table->index(['status', 'act_type']);
        });

        Schema::create('legal_act_protocol', function (Blueprint $table) {
            $table->foreignId('legal_act_id')->constrained()->cascadeOnDelete();
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->primary(['legal_act_id', 'protocol_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_act_protocol');
        Schema::dropIfExists('legal_acts');
    }
};
