<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Support\PokeApiFake;

beforeEach(function () {
    PokeApiFake::install();

    // A path that does not exist yet, inside a folder that does not exist yet.
    $this->dir = sys_get_temp_dir().'/pokedex-bench-'.uniqid();
    $this->output = $this->dir.'/nested/performance.md';
});

afterEach(fn () => File::deleteDirectory($this->dir));

test('prints cold and warm timings and writes a markdown report', function () {
    $exit = Artisan::call('pokedex:benchmark', ['--runs' => 1, '--output' => $this->output]);
    $printed = strtolower(Artisan::output());

    expect($exit)->toBe(0)
        ->and($printed)->toContain('cold')
        ->and($printed)->toContain('warm')
        ->and($printed)->toContain('/pokedex/25')
        ->and(File::exists($this->output))->toBeTrue();

    $report = File::get($this->output);

    expect($report)->toContain(now()->toDateString())
        ->and($report)->toContain('| Page | Cold cache (ms) | Warm cache (ms) | Faster by |')
        ->and($report)->toMatch('/\| Pokédex list.*\| [\d.,]+ \| [\d.,]+ \| [\d.,]+× \|/u')
        ->and($report)->toMatch('/\| Pokémon detail.*\| [\d.,]+ \| [\d.,]+ \| [\d.,]+× \|/u')
        ->and($report)->toMatch('/\| Sequential.*\| [\d.,]+ \|/u')
        ->and($report)->toMatch('/\| Pooled.*\| [\d.,]+ \|/u');
});

test('warm runs are served from the cache, so more runs never mean more PokéAPI requests', function () {
    Artisan::call('pokedex:benchmark', ['--runs' => 1, '--output' => $this->output]);
    $afterOneRun = Http::recorded()->count();

    Artisan::call('pokedex:benchmark', ['--runs' => 5, '--output' => $this->output]);
    $secondRunOnly = Http::recorded()->count() - $afterOneRun;

    expect($afterOneRun)->toBeGreaterThan(0)
        ->and($secondRunOnly)->toBe($afterOneRun);
});

test('reports exactly the PokéAPI requests the HTTP client made, and none on warm runs', function () {
    Artisan::call('pokedex:benchmark', ['--runs' => 2, '--output' => $this->output]);
    $report = File::get($this->output);

    // The last column of every table row: "26 → 0" for pages, "24" for the fetch comparison.
    preg_match_all('/\| (\d+)(?: → \d+)? \|\s*$/mu', $report, $counts);

    expect($counts[1])->toHaveCount(4)
        ->and(array_sum(array_map('intval', $counts[1])))->toBe(Http::recorded()->count())
        ->and(substr_count($report, ' → 0 |'))->toBe(2);
});

test('fails with a clear message and writes nothing when a page does not load', function () {
    PokeApiFake::failing();

    $exit = Artisan::call('pokedex:benchmark', ['--runs' => 1, '--output' => $this->output]);

    expect($exit)->toBe(1)
        ->and(Artisan::output())->toContain('HTTP 503')
        ->and(File::exists($this->output))->toBeFalse();
});

test('rejects fewer than one warm run', function (string $runs) {
    $exit = Artisan::call('pokedex:benchmark', ['--runs' => $runs, '--output' => $this->output]);

    expect($exit)->toBe(2)
        ->and(Artisan::output())->toContain('--runs')
        ->and(File::exists($this->output))->toBeFalse();
})->with(['0', '-3', 'many']);

test('a re-run replaces its own tables and keeps notes written around them', function () {
    Artisan::call('pokedex:benchmark', ['--runs' => 1, '--output' => $this->output]);
    File::append($this->output, "\n## Browser numbers\n\nMeasured by hand.\n");

    Artisan::call('pokedex:benchmark', ['--runs' => 1, '--output' => $this->output]);
    $report = File::get($this->output);

    expect($report)->toContain('Measured by hand.')
        ->and(substr_count($report, '| Page | Cold cache (ms) |'))->toBe(1);
});
