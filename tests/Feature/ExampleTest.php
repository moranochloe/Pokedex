<?php

use Tests\Support\PokeApiFake;

// The landing page loads today's featured Pokémon, so it needs the PokéAPI fake like
// every other test that renders Pokémon data (see HomeTest for why max_id is 56).
beforeEach(function () {
    PokeApiFake::install();
    config(['pokedex.max_id' => 56]);
});

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
});
