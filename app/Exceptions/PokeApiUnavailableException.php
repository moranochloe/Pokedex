<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * PokéAPI could not be reached (timeout, connection error, 5xx, 429, bad body)
 * and no cached copy exists to fall back on.
 */
final class PokeApiUnavailableException extends RuntimeException {}
