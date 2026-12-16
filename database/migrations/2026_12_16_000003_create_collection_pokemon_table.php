<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_pokemon', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained('collections')->cascadeOnDelete();
            $table->unsignedSmallInteger('pokemon_id');
            $table->timestamps();

            $table->unique(['collection_id', 'pokemon_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_pokemon');
    }
};
