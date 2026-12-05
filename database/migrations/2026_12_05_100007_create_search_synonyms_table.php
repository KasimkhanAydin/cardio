<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Словарь синонимов и сокращений для поиска: «ФП» → «фибрилляция предсердий».
     */
    public function up(): void
    {
        Schema::create('search_synonyms', function (Blueprint $table) {
            $table->id();
            $table->string('term')->unique();   // в нижнем регистре
            $table->json('synonyms');           // ["фибрилляция предсердий", "мерцательная аритмия"]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_synonyms');
    }
};
