<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import FavoriteButton from '@/components/pokedex/FavoriteButton.vue';
import PokeballLogo from '@/components/pokedex/PokeballLogo.vue';
import TypeBadge from '@/components/pokedex/TypeBadge.vue';
import { backdropFor, dexNumber } from '@/lib/pokemonTypes';
import { show } from '@/routes/pokedex';
import type { PokemonCard } from '@/types';

withDefaults(
    defineProps<{
        pokemon: PokemonCard;
        /** Position in the grid; staggers the entrance animation. */
        index?: number;
        showFavorite?: boolean;
    }>(),
    { index: 0, showFavorite: true },
);

const imageFailed = ref(false);
</script>

<template>
    <article
        class="group relative animate-fade-up"
        :style="{ '--delay': `${Math.min(index, 11) * 40}ms` }"
        data-test="pokemon-card"
    >
        <Link
            :href="show(pokemon.id)"
            class="block card-lift overflow-hidden rounded-2xl border bg-card shadow-sm outline-none focus-visible:ring-[3px] focus-visible:ring-ring/60"
        >
            <div
                class="relative aspect-square overflow-hidden"
                :style="{ background: backdropFor(pokemon.types) }"
            >
                <PokeballLogo
                    class="absolute -right-8 -bottom-8 size-36 opacity-20"
                    aria-hidden="true"
                />
                <img
                    v-if="!imageFailed"
                    :src="pokemon.artwork"
                    alt=""
                    width="475"
                    height="475"
                    loading="lazy"
                    decoding="async"
                    class="absolute inset-0 size-full object-contain p-4 drop-shadow-xl transition-transform duration-300 group-hover:scale-110 motion-reduce:transition-none"
                    @error="imageFailed = true"
                />
                <PokeballLogo
                    v-else
                    class="absolute inset-0 m-auto size-1/2 opacity-60"
                    aria-hidden="true"
                />
                <span
                    class="absolute top-2 left-2 rounded-full bg-black/40 px-2 py-0.5 text-[11px] font-semibold text-white tabular-nums backdrop-blur-sm"
                >
                    {{ dexNumber(pokemon.id) }}
                </span>
            </div>
            <div class="space-y-2 p-3">
                <h3 class="truncate text-sm font-semibold sm:text-base">
                    {{ pokemon.name }}
                </h3>
                <div class="flex flex-wrap gap-1">
                    <TypeBadge
                        v-for="type in pokemon.types"
                        :key="type"
                        :type="type"
                    />
                </div>
            </div>
        </Link>

        <FavoriteButton
            v-if="showFavorite"
            :pokemon-id="pokemon.id"
            :label="pokemon.name"
            class="absolute top-1 right-1"
        />
        <div v-if="$slots.actions" class="absolute top-[3.25rem] right-1">
            <slot name="actions" />
        </div>
    </article>
</template>
