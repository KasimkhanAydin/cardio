<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Сайты, с которых автоматически собираются протоколы и НПА.
     */
    public function up(): void
    {
        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();          // kazcts, endovascular, emdel, adilet...
            $table->string('name');
            $table->string('base_url');
            $table->string('driver');                  // ключ драйвера сбора (этап 2)
            $table->string('kind', 20);                // App\Enums\SourceKind
            // Чем выше, тем больше доверия при расхождении данных между источниками.
            $table->unsignedSmallInteger('priority')->default(50);
            $table->boolean('is_official')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamp('last_success_at')->nullable();
            $table->string('last_status', 20)->nullable(); // App\Enums\ScrapeRunStatus
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sources');
    }
};
