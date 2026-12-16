<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

const props = defineProps<{
    page: Paginated<unknown>;
    /** Props to refresh when changing page (leave out to reload everything). */
    only?: string[];
}>();

const current = usePage();

/** Same URL as now (so search and type filters survive) with `page` swapped. */
function hrefFor(target: number): string {
    const [path, query = ''] = current.url.split('?');
    const params = new URLSearchParams(query);

    if (target <= 1) {
        params.delete('page');
    } else {
        params.set('page', String(target));
    }

    const qs = params.toString();

    return qs ? `${path}?${qs}` : path;
}

/** 1 … 4 5 [6] 7 8 … 42, with the gaps marked as null. */
const items = computed<(number | null)[]>(() => {
    const { current_page: now, last_page: last } = props.page;
    const wanted = new Set([1, last, now - 1, now, now + 1]);
    const pages = [...wanted]
        .filter((n) => n >= 1 && n <= last)
        .sort((a, b) => a - b);
    const out: (number | null)[] = [];

    pages.forEach((n, i) => {
        if (i > 0 && n - pages[i - 1] > 1) {
            out.push(null);
        }

        out.push(n);
    });

    return out;
});

const cell =
    'inline-flex h-11 min-w-11 items-center justify-center rounded-lg border px-3 text-sm font-medium outline-none transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/60';
</script>

<template>
    <nav
        v-if="page.last_page > 1"
        aria-label="Pagination"
        class="flex flex-col items-center gap-3"
        data-test="pagination"
    >
        <ul class="flex items-center gap-1.5">
            <li>
                <Link
                    v-if="page.current_page > 1"
                    :href="hrefFor(page.current_page - 1)"
                    :only="only"
                    :class="cn(cell, 'gap-1 bg-background hover:bg-accent')"
                    rel="prev"
                >
                    <ChevronLeft class="size-4" aria-hidden="true" />
                    <span class="hidden sm:inline">Previous</span>
                    <span class="sr-only sm:hidden">Previous page</span>
                </Link>
                <span
                    v-else
                    :class="cn(cell, 'gap-1 opacity-40')"
                    aria-disabled="true"
                >
                    <ChevronLeft class="size-4" aria-hidden="true" />
                    <span class="hidden sm:inline">Previous</span>
                </span>
            </li>

            <!-- Phones get "Page 3 of 43"; numbered links need room. -->
            <li class="px-3 text-sm text-muted-foreground sm:hidden">
                Page {{ page.current_page }} of {{ page.last_page }}
            </li>

            <li
                v-for="(item, i) in items"
                :key="`${i}-${item}`"
                class="hidden sm:block"
            >
                <span
                    v-if="item === null"
                    class="px-1 text-muted-foreground"
                    aria-hidden="true"
                    >…</span
                >
                <span
                    v-else-if="item === page.current_page"
                    :class="
                        cn(
                            cell,
                            'border-primary bg-primary text-primary-foreground',
                        )
                    "
                    aria-current="page"
                >
                    {{ item }}
                </span>
                <Link
                    v-else
                    :href="hrefFor(item)"
                    :only="only"
                    :class="cn(cell, 'bg-background hover:bg-accent')"
                    :aria-label="`Page ${item}`"
                >
                    {{ item }}
                </Link>
            </li>

            <li>
                <Link
                    v-if="page.current_page < page.last_page"
                    :href="hrefFor(page.current_page + 1)"
                    :only="only"
                    :class="cn(cell, 'gap-1 bg-background hover:bg-accent')"
                    rel="next"
                >
                    <span class="hidden sm:inline">Next</span>
                    <span class="sr-only sm:hidden">Next page</span>
                    <ChevronRight class="size-4" aria-hidden="true" />
                </Link>
                <span
                    v-else
                    :class="cn(cell, 'gap-1 opacity-40')"
                    aria-disabled="true"
                >
                    <span class="hidden sm:inline">Next</span>
                    <ChevronRight class="size-4" aria-hidden="true" />
                </span>
            </li>
        </ul>
    </nav>
</template>
