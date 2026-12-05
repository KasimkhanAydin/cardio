<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * is_archived — источник пометил документ как архивный (emdel).
     * source_item_id — из какой найденной ссылки получена версия.
     * meta — прочие сведения из источника: распознан ли скан, исходный адрес и т. п.
     */
    public function up(): void
    {
        Schema::table('protocol_versions', function (Blueprint $table) {
            $table->boolean('is_archived')->default(false);
            $table->unsignedBigInteger('source_item_id')->nullable()->index();
            $table->json('meta')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('protocol_versions', function (Blueprint $table) {
            $table->dropIndex(['source_item_id']);
            $table->dropColumn(['is_archived', 'source_item_id', 'meta']);
        });
    }
};
