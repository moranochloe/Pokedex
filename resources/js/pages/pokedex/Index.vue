<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { SearchX, SlidersHorizontal, X } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import EmptyState from '@/components/pokedex/EmptyState.vue';
import Pagination from '@/components/pokedex/Pagination.vue';
import PokemonGrid from '@/components/pokedex/PokemonGrid.vue';
import SearchBar from '@/components/pokedex/SearchBar.vue';
import SectionHeading from '@/components/pokedex/SectionHeading.vue';
import TypeFilter from '@/components/pokedex/TypeFilter.vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { typeStyle } from '@/lib/pokemonTypes';
import { index } from '@/routes/pokedex';
import type {
    Paginated,
    PokedexFilters,
    PokemonCard as PokemonCardData,
} from '@/types';

const props = defineProps<{
    pokemon: Paginated<PokemonCardData>;
    filters: PokedexFilters;
    types: string[];
}>();

// Only the grid and the filter echo change between searches; the type list never does.
const refresh = ['pokemon', 'filters'];

const search = ref(props.filters.q);
const type = ref<string | null>(props.filters.type);
const filtersOpen = ref(false);
const loading = ref(false);

const hasFilters = computed(
    () => search.value.trim() !== '' || type.value !== null,
);

const summary = computed(() => {
    const { total, from, to } = props.pokemon;

    if (total === 0 || from === null || to === null) {
        return 'No Pokémon match';
    }

    return `Showing ${from.toLocaleString()}–${to.toLocaleString()} of ${total.toLocaleString()} Pokémon`;
});

const key = (q: string, t: string | null) => `${q}\u0000${t ?? ''}`;
let lastRequested = key(props.filters.q, props.filters.type);

/** Ask the server for the current search + type (page resets to 1). */
function apply() {
    const q = search.value.trim();
    const next = key(q, type.value);

    // Typing a space, or the echo of our own request, shouldn't fire another visit.
    if (next === lastRequested) {
        return;
    }

    lastRequested = next;

    router.get(
        index.url(),
        { q: q || undefined, type: type.value ?? undefined },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: refresh,
        },
    );
}

const applyDebounced = useDebounceFn(apply, 300);

watch(search, () => applyDebounced());
watch(type, () => {
    filtersOpen.value = false;
    apply();
});

// Back/forward and "Clear filters" change the URL; mirror it into the inputs.
watch(
    () => props.filters,
    (filters) => {
        lastRequested = key(filters.q, filters.type);

        if (filters.q !== search.value.trim()) {
            search.value = filters.q;
        }

        if (filters.type !== type.value) {
            type.value = filters.type;
        }
    },
);

function clearFilters() {
    search.value = '';
    type.value = null;
    apply();
}

// Skeletons while a search/filter/page request is in flight. A short delay avoids
// a flash of placeholders when the answer comes straight from the cache.
let skeletonTimer: ReturnType<typeof setTimeout> | undefined;
const stops: Array<() => void> = [];

onMounted(() => {
    stops.push(
        router.on('start', (event) => {
            if (event.detail.visit.url.pathname === index.definition.url) {
                skeletonTimer = setTimeout(() => (loading.value = true), 120);
            }
        }),
        router.on('finish', () => {
            clearTimeout(skeletonTimer);
            loading.value = false;
        }),
    );
});

onBeforeUnmount(() => {
    clearTimeout(skeletonTimer);
    stops.forEach((stop) => stop());
});
</script>

<template>
    <Head title="Pokédex" />

    <div class="bg-brand-glow">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12">
            <SectionHeading
                as="h1"
                eyebrow="National Pokédex"
                title="Find your next favorite Pokémon"
                description="Search by name or Pokédex number, narrow things down by type, and open any Pokémon for its stats, abilities and evolutions."
                class="animate-fade-up"
            />

            <div class="mt-6 space-y-3">
                <div class="flex gap-2">
                    <SearchBar v-model="search" class="min-w-0 flex-1" />

                    <!-- Below md the type chips live in a bottom sheet. -->
                    <Sheet v-model:open="filtersOpen">
                        <SheetTrigger as-child>
                            <Button
                                variant="outline"
                                class="relative h-12 gap-2 rounded-xl px-4 md:hidden"
                                data-test="filters-trigger"
                            >
                                <SlidersHorizontal aria-hidden="true" />
                                Type
                                <template v-if="type">
                                    <span
                                        class="size-2 rounded-full bg-primary"
                                        aria-hidden="true"
                                    />
                                    <span class="sr-only">(filter active)</span>
                                </template>
                            </Button>
                        </SheetTrigger>
                        <SheetContent
                            side="bottom"
                            class="max-h-[85vh] gap-0 overflow-y-auto rounded-t-2xl"
                        >
                            <SheetHeader class="text-left">
                                <SheetTitle>Filter by type</SheetTitle>
                                <SheetDescription>
                                    Pick a type to see only those Pokémon.
                                </SheetDescription>
                            </SheetHeader>
                            <div class="px-4 pb-6">
                                <TypeFilter
                                    v-model="type"
                                    :types="types"
                                    size="lg"
                                />
                            </div>
                        </SheetContent>
                    </Sheet>
                </div>

                <TypeFilter
                    v-model="type"
                    :types="types"
                    class="hidden md:flex"
                />
            </div>

            <div
                class="mt-6 flex min-h-11 flex-wrap items-center justify-between gap-x-4 gap-y-1 text-sm text-muted-foreground"
            >
                <p aria-live="polite" data-test="results-summary">
                    {{ summary }}
                    <template v-if="filters.q">
                        for “<span class="font-medium text-foreground">{{
                            filters.q
                        }}</span
                        >”
                    </template>
                    <template v-if="filters.type">
                        in
                        <span class="font-medium text-foreground">{{
                            typeStyle(filters.type).label
                        }}</span>
                    </template>
                </p>
                <Button
                    v-if="hasFilters && pokemon.data.length > 0"
                    variant="ghost"
                    size="sm"
                    class="min-h-11 sm:min-h-8"
                    data-test="clear-filters"
                    @click="clearFilters"
                >
                    <X aria-hidden="true" />
                    Clear filters
                </Button>
            </div>

            <PokemonGrid
                v-if="loading || pokemon.data.length > 0"
                :pokemon="pokemon.data"
                :loading="loading"
                class="mt-2"
            />
            <EmptyState
                v-else
                :icon="SearchX"
                title="No Pokémon found"
                description="Nothing matches that search. Check the spelling, try a Pokédex number, or loosen the type filter."
                class="mt-2"
            >
                <Button data-test="empty-clear" @click="clearFilters">
                    Clear filters
                </Button>
            </EmptyState>

            <Pagination :page="pokemon" :only="refresh" class="mt-10" />
        </div>
    </div>
</template>
