<?php

use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CollectionPokemonController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PokedexController;
use App\Http\Controllers\PokemonController;
use App\Http\Controllers\PokemonNoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('pokedex', [PokedexController::class, 'index'])->name('pokedex.index');
Route::get('pokedex/{pokemon}', [PokemonController::class, 'show'])->name('pokedex.show');

Route::middleware('auth')->group(function () {
    Route::get('favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('favorites', [FavoriteController::class, 'store'])->name('favorites.store');
    Route::delete('favorites/{pokemonId}', [FavoriteController::class, 'destroy'])
        ->whereNumber('pokemonId')
        ->name('favorites.destroy');

    Route::put('notes/{pokemonId}', [PokemonNoteController::class, 'upsert'])
        ->whereNumber('pokemonId')
        ->name('notes.upsert');
    Route::delete('notes/{pokemonId}', [PokemonNoteController::class, 'destroy'])
        ->whereNumber('pokemonId')
        ->name('notes.destroy');

    Route::resource('collections', CollectionController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::post('collections/{collection}/pokemon', [CollectionPokemonController::class, 'store'])
        ->name('collections.pokemon.store');
    Route::delete('collections/{collection}/pokemon/{pokemonId}', [CollectionPokemonController::class, 'destroy'])
        ->whereNumber('pokemonId')
        ->name('collections.pokemon.destroy');
});

// Unknown URLs go through the web middleware too, so the friendly 404 page has its shared props.
Route::fallback(fn () => abort(404));

require __DIR__.'/settings.php';
