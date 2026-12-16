<?php

use App\Models\PokemonNote;
use App\Models\User;
use Tests\Support\PokeApiFake;

beforeEach(fn () => PokeApiFake::install());

test('guests are redirected', function () {
    $this->put(route('notes.upsert', 25), ['body' => 'Hi'])->assertRedirect(route('login'));
    $this->delete(route('notes.destroy', 25))->assertRedirect(route('login'));

    expect(PokemonNote::count())->toBe(0);
});

test('the first save creates a note and the second edits the same row', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from(route('pokedex.show', 25))
        ->put(route('notes.upsert', 25), ['body' => 'First thoughts'])
        ->assertRedirect(route('pokedex.show', 25))
        ->assertSessionHasNoErrors();

    $this->actingAs($user)->put(route('notes.upsert', 25), ['body' => 'Changed my mind'])
        ->assertSessionHasNoErrors();

    $notes = $user->notes()->get();
    expect($notes)->toHaveCount(1)
        ->and($notes[0]->body)->toBe('Changed my mind')
        ->and($notes[0]->pokemon_id)->toBe(25);
});

test('body is required, not just whitespace, and at most 2000 characters', function (mixed $body, bool $valid) {
    $response = $this->actingAs(User::factory()->create())->put(route('notes.upsert', 25), ['body' => $body]);

    $valid ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('body');
    expect(PokemonNote::count())->toBe($valid ? 1 : 0);
})->with([
    'missing' => [null, false],
    'blank' => ['   ', false],
    '2001 characters' => [str_repeat('n', 2001), false],
    '2000 characters' => [str_repeat('n', 2000), true],
]);

test('the pokemon id must be 1..1025', function (int $id) {
    $this->actingAs(User::factory()->create())->put(route('notes.upsert', $id), ['body' => 'x'])
        ->assertSessionHasErrors('pokemon_id');

    expect(PokemonNote::count())->toBe(0);
})->with(['zero' => 0, 'past the end' => 1026]);

test('users keep separate notes for the same pokemon and can only delete their own', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    PokemonNote::factory()->for($me)->create(['pokemon_id' => 25, 'body' => 'mine']);
    PokemonNote::factory()->for($other)->create(['pokemon_id' => 25, 'body' => 'theirs']);

    $this->actingAs($me)->put(route('notes.upsert', 25), ['body' => 'mine, edited']);
    expect($other->notes()->firstOrFail()->body)->toBe('theirs');

    $this->actingAs($me)->delete(route('notes.destroy', 25))->assertRedirect();

    expect($me->notes()->count())->toBe(0)
        ->and($other->notes()->count())->toBe(1);
});

test('deleting a note that does not exist is a no-op, not an error', function () {
    $this->actingAs(User::factory()->create())->delete(route('notes.destroy', 25))
        ->assertRedirect()
        ->assertSessionHasNoErrors();
});
