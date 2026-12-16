<?php

namespace App\Console\Commands;

use App\Http\Middleware\HandleInertiaRequests;
use App\Services\PokeApi\PokeApiService;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use RuntimeException;

class PokedexBenchmark extends Command
{
    private const START = '<!-- pokedex:benchmark:start -->';

    private const END = '<!-- pokedex:benchmark:end -->';

    protected $signature = 'pokedex:benchmark
        {--runs=3 : Warm runs per page; the median is reported}
        {--output=docs/performance.md : Markdown report to create or update}';

    protected $description = 'Measure cold vs warm cache page loads and sequential vs pooled PokéAPI requests';

    /** Outbound PokéAPI request attempts seen so far (one per HTTP attempt, retries included). */
    private int $requests = 0;

    private string $inertiaVersion = '';

    public function handle(PokeApiService $api): int
    {
        $runs = filter_var($this->option('runs'), FILTER_VALIDATE_INT);

        if ($runs === false || $runs < 1) {
            $this->components->error('The --runs option must be a whole number of at least 1.');

            return self::INVALID;
        }

        // Benchmark requests must not write session rows or add database time to the numbers.
        config(['session.driver' => 'array']);
        Event::listen(RequestSending::class, function (): void {
            $this->requests++;
        });

        $this->inertiaVersion = (string) app(HandleInertiaRequests::class)->version(Request::create('/'));

        try {
            // Boot the HTTP stack once so the first timed page is not charged for it.
            $this->send('/up', null, expect: null);

            $pages = [
                $this->measurePage($api, 'Pokédex list', '/pokedex', null, $runs),
                $this->measurePage($api, 'Pokémon detail', '/pokedex/25', ['pokedex/Show', 'evolution,abilityEffects'], $runs),
            ];

            $hydration = $this->measureHydration($api);
        } catch (RuntimeException $e) {
            $this->components->error($e->getMessage().' Nothing was written.');

            return self::FAILURE;
        }

        $this->printTables($pages, $hydration);

        $path = $this->reportPath((string) $this->option('output'));
        $this->write($path, $this->block($pages, $hydration, $runs));
        $this->components->info("Report written to $path");

        return self::SUCCESS;
    }

    /**
     * @param  array{0: string, 1: string}|null  $partial  Inertia component and partial props to reload after the first visit
     * @return array{label: string, cold: float, warm: float, cold_requests: int, warm_requests: int}
     */
    private function measurePage(PokeApiService $api, string $name, string $uri, ?array $partial, int $runs): array
    {
        $api->flush();
        $cold = $this->timed(fn () => $this->visit($uri, $partial));

        $warmTimes = [];
        $warmRequests = 0;

        for ($i = 0; $i < $runs; $i++) {
            $warm = $this->timed(fn () => $this->visit($uri, $partial));
            $warmTimes[] = $warm['ms'];
            $warmRequests += $warm['requests'];
        }

        $this->line(sprintf('%s: cold %.1f ms, warm median %.1f ms over %d run(s)', $uri, $cold['ms'], $this->median($warmTimes), $runs));

        return [
            'label' => "$name ($uri)",
            'cold' => $cold['ms'],
            'warm' => $this->median($warmTimes),
            'cold_requests' => $cold['requests'],
            'warm_requests' => $warmRequests,
        ];
    }

    /**
     * Hydrate one page of cards on an empty cache, one request after another and then as one pool.
     *
     * @return array{sequential: array{ms: float, requests: int}, pooled: array{ms: float, requests: int}}
     */
    private function measureHydration(PokeApiService $api): array
    {
        $ids = range(1, (int) config('pokedex.per_page'));

        $api->flush();
        $sequential = $this->timed(function () use ($api, $ids): void {
            foreach ($ids as $id) {
                $api->pokemon($id);
            }
        });

        $api->flush();
        $pooled = $this->timed(function () use ($api, $ids): void {
            $api->pokemonMany($ids);
        });

        return ['sequential' => $sequential, 'pooled' => $pooled];
    }

    /**
     * @param  array{0: string, 1: string}|null  $partial
     */
    private function visit(string $uri, ?array $partial): void
    {
        $this->send($uri, null);

        if ($partial !== null) {
            $this->send($uri, $partial);
        }
    }

    /**
     * One Inertia request through the HTTP kernel. A null $expect skips the status check.
     *
     * @param  array{0: string, 1: string}|null  $partial
     */
    private function send(string $uri, ?array $partial, ?int $expect = 200): void
    {
        $request = Request::create($uri);
        $request->headers->add([
            'Accept' => 'text/html, application/xhtml+xml',
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $this->inertiaVersion,
        ]);

        if ($partial !== null) {
            $request->headers->add([
                'X-Inertia-Partial-Component' => $partial[0],
                'X-Inertia-Partial-Data' => $partial[1],
            ]);
        }

        $status = app(Kernel::class)->handle($request)->getStatusCode();

        if ($expect !== null && $status !== $expect) {
            throw new RuntimeException("GET $uri returned HTTP $status.");
        }
    }

    /**
     * @return array{ms: float, requests: int}
     */
    private function timed(Closure $work): array
    {
        $before = $this->requests;
        $start = hrtime(true);

        $work();

        return [
            'ms' => (hrtime(true) - $start) / 1_000_000,
            'requests' => $this->requests - $before,
        ];
    }

    /**
     * @param  list<float>  $values
     */
    private function median(array $values): float
    {
        sort($values);
        $middle = intdiv(count($values), 2);

        return count($values) % 2 === 1
            ? $values[$middle]
            : ($values[$middle - 1] + $values[$middle]) / 2;
    }

    private function ms(float $value): string
    {
        return number_format($value, 1, '.', '');
    }

    private function factor(float $slow, float $fast): string
    {
        return $this->ms($slow / max($fast, 0.01)).'×';
    }

    /**
     * @param  list<array{label: string, cold: float, warm: float, cold_requests: int, warm_requests: int}>  $pages
     * @param  array{sequential: array{ms: float, requests: int}, pooled: array{ms: float, requests: int}}  $hydration
     */
    private function printTables(array $pages, array $hydration): void
    {
        $this->newLine();
        $this->table(
            ['Page', 'Cold cache (ms)', 'Warm cache (ms)', 'Faster by', 'PokéAPI requests (cold → warm)'],
            array_map(fn (array $page): array => [
                $page['label'],
                $this->ms($page['cold']),
                $this->ms($page['warm']),
                $this->factor($page['cold'], $page['warm']),
                $page['cold_requests'].' → '.$page['warm_requests'],
            ], $pages),
        );

        $this->table(
            ['Fetching '.config('pokedex.per_page').' Pokémon on an empty cache', 'Time (ms)', 'PokéAPI requests'],
            [
                ['Sequential', $this->ms($hydration['sequential']['ms']), $hydration['sequential']['requests']],
                ['Pooled', $this->ms($hydration['pooled']['ms']), $hydration['pooled']['requests']],
            ],
        );
    }

    /**
     * @param  list<array{label: string, cold: float, warm: float, cold_requests: int, warm_requests: int}>  $pages
     * @param  array{sequential: array{ms: float, requests: int}, pooled: array{ms: float, requests: int}}  $hydration
     */
    private function block(array $pages, array $hydration, int $runs): string
    {
        $rows = implode("\n", array_map(fn (array $page): string => sprintf(
            '| %s | %s | %s | %s | %d → %d |',
            $page['label'],
            $this->ms($page['cold']),
            $this->ms($page['warm']),
            $this->factor($page['cold'], $page['warm']),
            $page['cold_requests'],
            $page['warm_requests'],
        ), $pages));

        $perPage = (int) config('pokedex.per_page');
        $sequential = $hydration['sequential'];
        $pooled = $hydration['pooled'];
        $store = (string) config('cache.default');

        return implode("\n", [
            self::START,
            '## Cache and request benchmark',
            '',
            sprintf(
                'Generated by `php artisan pokedex:benchmark --runs=%d` on %s (PHP %s, Laravel %s, cache store `%s`, PokéAPI `%s`).',
                $runs,
                now()->toDateString(),
                PHP_VERSION,
                Application::VERSION,
                $store,
                config('services.pokeapi.base_url'),
            ),
            '',
            "Each page is loaded in-process through the HTTP kernel with Inertia headers, so a number covers routing, middleware, the controller, every PokéAPI call and the JSON response. Network latency to PokéAPI is included; browser rendering is not. The PokéAPI cache is cleared before each cold run, and the warm figure is the median of $runs run(s). The detail page includes the deferred evolution-chain and ability requests the browser sends right after it.",
            '',
            '### Cold vs warm cache',
            '',
            '| Page | Cold cache (ms) | Warm cache (ms) | Faster by | PokéAPI requests (cold → warm) |',
            '|---|---:|---:|---:|---|',
            $rows,
            '',
            "### Fetching $perPage Pokémon on an empty cache",
            '',
            '| Method | Time (ms) | PokéAPI requests |',
            '|---|---:|---:|',
            sprintf('| Sequential (one request after another) | %s | %d |', $this->ms($sequential['ms']), $sequential['requests']),
            sprintf('| Pooled (`pokemonMany`, requests in parallel) | %s | %d |', $this->ms($pooled['ms']), $pooled['requests']),
            '',
            'Pooling is '.$this->factor($sequential['ms'], $pooled['ms']).' faster than fetching one by one.',
            self::END,
        ]);
    }

    private function reportPath(string $output): string
    {
        return preg_match('~^(?:[A-Za-z]:)?[\\\\/]~', $output) === 1 ? $output : base_path($output);
    }

    /**
     * Create the report, replace this command's own section in it, or append the section to a file that has none.
     * Anything written around the section is kept.
     */
    private function write(string $path, string $block): void
    {
        File::ensureDirectoryExists(dirname($path));

        if (! File::exists($path)) {
            File::put($path, "# Performance\n\nServer-side figures come from `php artisan pokedex:benchmark`; notes added around them are kept when it is re-run.\n\n$block\n");

            return;
        }

        $existing = File::get($path);
        $section = '~'.preg_quote(self::START, '~').'.*?'.preg_quote(self::END, '~').'~s';

        File::put($path, preg_match($section, $existing) === 1
            ? (string) preg_replace_callback($section, fn (): string => $block, $existing, 1)
            : rtrim($existing)."\n\n$block\n");
    }
}
