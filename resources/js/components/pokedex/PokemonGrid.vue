<script setup lang="ts">
import PokemonCardView from '@/components/pokedex/PokemonCard.vue';
import PokemonCardSkeleton from '@/components/pokedex/PokemonCardSkeleton.vue';
import type { PokemonCard } from '@/types';

withDefaults(
    defineProps<{
        pokemon: PokemonCard[];
        /** Show placeholder cards instead of the Pokémon (a request is in flight). */
        loading?: boolean;
        skeletonCount?: number;
    }>(),
    { loading: false, skeletonCount: 24 },
);
</script>

<template>
    <div
        class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-6"
        :aria-busy="loading"
    >
        <template v-if="loading">
            <PokemonCardSkeleton v-for="n in skeletonCount" :key="`s${n}`" />
        </template>
        <template v-else>
            <template v-for="(item, index) in pokemon" :key="item.id">
                <!-- Pages can swap the card for one with extra actions. -->
                <slot name="card" :pokemon="item" :index="index">
                    <PokemonCardView :pokemon="item" :index="index" />
                </slot>
            </template>
        </template>
    </div>
</template>
