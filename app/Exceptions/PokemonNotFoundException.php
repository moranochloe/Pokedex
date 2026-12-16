<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The requested Pokémon/resource does not exist (API 404, id out of range, malformed name).
 */
final class PokemonNotFoundException extends RuntimeException {}
