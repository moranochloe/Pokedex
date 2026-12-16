<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Heart } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/pokedex/EmptyState.vue';
import Pagination from '@/components/pokedex/Pagination.vue';
import PokemonGrid from '@/components/pokedex/PokemonGrid.vue';
import SectionHeading from '@/components/pokedex/SectionHeading.vue';
import { Button } from '@/components/ui/button';
import { index as pokedex } from '@/routes/pokedex';
import type { Paginated, PokemonCard } from '@/types';

const props = defineProps<{
    pokemon: Paginated<PokemonCard>;
}>();

const summary = computed(() => {
    const { total, from, to } = props.pokemon;

    if (total === 0) {
        return '';
    }

    return total === 1
        ? '1 favorite'
        : `Showing ${from}–${to} of ${total} favorites`;
});
</script>

<template>
    <Head title="My favorites" />

    <div class="bg-brand-glow">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12">
            <SectionHeading
                as="h1"
                eyebrow="Your shortlist"
                title="My favorites"
                description="The Pokémon you've hearted, newest first. Tap the heart again to take one off the list."
                class="animate-fade-up"
            />

            <p
                v-if="summary"
                class="mt-6 text-sm text-muted-foreground"
                aria-live="polite"
                data-test="favorites-summary"
            >
                {{ summary }}
            </p>

            <PokemonGrid
                v-if="pokemon.data.length > 0"
                :pokemon="pokemon.data"
                class="mt-3"
            />
            <EmptyState
                v-else
                :icon="Heart"
                title="No favorites yet"
                description="Heart a Pokémon from the Pokédex or its detail page and it will show up here."
                class="mt-6"
            >
                <Button as-child class="min-h-11">
                    <Link :href="pokedex()" data-test="browse-pokedex">
                        Browse the Pokédex
                    </Link>
                </Button>
            </EmptyState>

            <Pagination :page="pokemon" class="mt-10" />
        </div>
    </div>
</template>
