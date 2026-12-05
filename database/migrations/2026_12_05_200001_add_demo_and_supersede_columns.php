<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * is_demo — записи из демо-набора (php artisan cardio:demo), их можно удалить одной командой.
     * superseded_by_id — у устаревшего протокола: какой протокол его заменил.
     */
    public function up(): void
    {
        Schema::table('protocols', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false)->index();
            $table->unsignedBigInteger('superseded_by_id')->nullable()->index();
        });

        Schema::table('legal_acts', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::table('protocols', function (Blueprint $table) {
            $table->dropIndex(['is_demo']);
            $table->dropIndex(['superseded_by_id']);
            $table->dropColumn(['is_demo', 'superseded_by_id']);
        });

        Schema::table('legal_acts', function (Blueprint $table) {
            $table->dropIndex(['is_demo']);
            $table->dropColumn('is_demo');
        });
    }
};
