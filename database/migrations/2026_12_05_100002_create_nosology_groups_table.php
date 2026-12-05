<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Каталог нозологий: группы (ИБС/ОКС, аритмии...) и подгруппы (ФП, брадиаритмии...).
     */
    public function up(): void
    {
        Schema::create('nosology_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('nosology_groups')->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('name_kk')->nullable();
            $table->string('short_name')->nullable();  // для плиток: «ИБС/ОКС»
            $table->text('description')->nullable();
            // Префиксы МКБ-10 для автоматической привязки протоколов: ["I20.0", "I21", ...]
            $table->json('icd_prefixes')->nullable();
            // Слова в названии протокола для привязки, если кодов МКБ нет.
            $table->json('keywords')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('show_on_home')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nosology_groups');
    }
};
