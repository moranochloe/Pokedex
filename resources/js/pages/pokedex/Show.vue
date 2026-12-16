<script setup lang="ts">
import { Deferred, Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Ruler, Weight } from '@lucide/vue';
import { computed, ref } from 'vue';
import AbilityList from '@/components/pokedex/AbilityList.vue';
import CollectionPicker from '@/components/pokedex/CollectionPicker.vue';
import ErrorState from '@/components/pokedex/ErrorState.vue';
import EvolutionChain from '@/components/pokedex/EvolutionChain.vue';
import FavoriteButton from '@/components/pokedex/FavoriteButton.vue';
import NoteEditor from '@/components/pokedex/NoteEditor.vue';
import PokeballLogo from '@/components/pokedex/PokeballLogo.vue';
import StatBar from '@/components/pokedex/StatBar.vue';
import TypeBadge from '@/components/pokedex/TypeBadge.vue';
import { Skeleton } from '@/components/ui/skeleton';
import { backdropFor, dexNumber, typeStyle } from '@/lib/pokemonTypes';
import { index, show } from '@/routes/pokedex';
import type {
    CollectionMembership,
    EvolutionNode,
    PokemonDetail,
    PokemonNote,
} from '@/types';

const props = defineProps<{
    pokemon: PokemonDetail;
    isFavorite: boolean;
    note: PokemonNote | null;
    collections: CollectionMembership[];
    // Deferred: absent on first paint, then filled in (or rescued if the API fails).
    evolution?: EvolutionNode | null;
    abilityEffects?: Record<string, string | null>;
}>();

const imageFailed = ref(false);
const accent = computed(() => typeStyle(props.pokemon.types[0] ?? 'normal').bg);
const statTotal = computed(() =>
    props.pokemon.stats.reduce((sum, stat) => sum + stat.value, 0),
);
const doesNotEvolve = computed(
    () => !props.evolution || props.evolution.children.length === 0,
);

function retryEvolution() {
    router.reload({ only: ['evolution'] });
}
</script>

<template>
    <Head :title="`${pokemon.name} ${dexNumber(pokemon.id)}`" />

    <!-- Keyed so prev/next (same page component) starts fresh: notes, dialogs, stat animation. -->
    <div :key="pokemon.id" class="bg-brand-glow">
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10">
            <nav
                class="mb-4 flex items-center justify-between gap-2"
                aria-label="Pokémon navigation"
            >
                <Link
                    :href="index()"
                    class="inline-flex min-h-11 items-center gap-1 rounded-md pr-2 text-sm font-medium text-muted-foreground hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/60 focus-visible:outline-none"
                >
                    <ChevronLeft class="size-4" aria-hidden="true" />
                    All Pokémon
                </Link>
                <div class="flex items-center gap-1">
                    <Link
                        v-if="pokemon.prev_id"
                        :href="show(pokemon.prev_id)"
                        rel="prev"
                        class="inline-flex min-h-11 items-center gap-1 rounded-lg border bg-background px-3 text-sm font-medium hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/60 focus-visible:outline-none"
                        data-test="prev-pokemon"
                    >
                        <ChevronLeft class="size-4" aria-hidden="true" />
                        <span class="sr-only">Previous Pokémon</span>
                        {{ dexNumber(pokemon.prev_id) }}
                    </Link>
                    <Link
                        v-if="pokemon.next_id"
                        :href="show(pokemon.next_id)"
                        rel="next"
                        class="inline-flex min-h-11 items-center gap-1 rounded-lg border bg-background px-3 text-sm font-medium hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/60 focus-visible:outline-none"
                        data-test="next-pokemon"
                    >
                        <span class="sr-only">Next Pokémon</span>
                        {{ dexNumber(pokemon.next_id) }}
                        <ChevronRight class="size-4" aria-hidden="true" />
                    </Link>
                </div>
            </nav>

            <!-- Hero -->
            <section
                class="grid animate-fade-up overflow-hidden rounded-3xl border bg-card shadow-sm md:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]"
                aria-labelledby="pokemon-name"
            >
                <div
                    class="relative flex aspect-square items-center justify-center overflow-hidden md:aspect-auto md:min-h-[26rem]"
                    :style="{ background: backdropFor(pokemon.types) }"
                >
                    <PokeballLogo
                        class="absolute -right-12 -bottom-12 size-72 opacity-20"
                        aria-hidden="true"
                    />
                    <img
                        v-if="!imageFailed"
                        :src="pokemon.artwork"
                        :alt="`Official artwork of ${pokemon.name}`"
                        width="475"
                        height="475"
                        decoding="async"
                        class="relative z-10 size-4/5 max-w-sm object-contain drop-shadow-2xl"
                        data-test="pokemon-artwork"
                        @error="imageFailed = true"
                    />
                    <PokeballLogo
                        v-else
                        class="relative z-10 size-1/2 opacity-60"
                        role="img"
                        :aria-label="`No artwork available for ${pokemon.name}`"
                    />
                    <span
                        class="absolute top-4 left-4 z-10 rounded-full bg-black/40 px-3 py-1 text-sm font-semibold text-white tabular-nums backdrop-blur-sm"
                    >
                        {{ dexNumber(pokemon.id) }}
                    </span>
                </div>

                <div class="flex flex-col gap-5 p-6 sm:p-8">
                    <div class="space-y-2">
                        <h1
                            id="pokemon-name"
                            class="text-4xl font-extrabold tracking-tight sm:text-5xl"
                        >
                            {{ pokemon.name }}
                        </h1>
                        <p
                            v-if="pokemon.genus"
                            class="text-base text-muted-foreground"
                        >
                            {{ pokemon.genus }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <TypeBadge
                            v-for="type in pokemon.types"
                            :key="type"
                            :type="type"
                            size="lg"
                        />
                    </div>

                    <p
                        class="text-pretty text-muted-foreground"
                        data-test="pokemon-description"
                    >
                        {{ pokemon.description ?? 'No description available.' }}
                    </p>

                    <dl class="grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-muted/60 p-3">
                            <dt
                                class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground"
                            >
                                <Ruler class="size-3.5" aria-hidden="true" />
                                Height
                            </dt>
                            <dd class="text-lg font-semibold tabular-nums">
                                {{ pokemon.height_m.toFixed(1) }} m
                            </dd>
                        </div>
                        <div class="rounded-xl bg-muted/60 p-3">
                            <dt
                                class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground"
                            >
                                <Weight class="size-3.5" aria-hidden="true" />
                                Weight
                            </dt>
                            <dd class="text-lg font-semibold tabular-nums">
                                {{ pokemon.weight_kg.toFixed(1) }} kg
                            </dd>
                        </div>
                    </dl>

                    <div class="flex flex-wrap items-center gap-2">
                        <FavoriteButton
                            :pokemon-id="pokemon.id"
                            :label="pokemon.name"
                            variant="solid"
                            show-label
                            :only="['isFavorite', 'favoriteIds']"
                        />
                        <CollectionPicker
                            :pokemon-id="pokemon.id"
                            :pokemon-name="pokemon.name"
                            :collections="collections"
                        />
                    </div>
                </div>
            </section>

            <div class="mt-6 grid gap-6 lg:grid-cols-2">
                <section
                    class="animate-fade-up rounded-3xl border bg-card p-6 shadow-sm"
                    style="--delay: 80ms"
                    aria-labelledby="stats-heading"
                >
                    <div class="mb-4 flex items-baseline justify-between">
                        <h2 id="stats-heading" class="text-lg font-bold">
                            Base stats
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            Total
                            <span
                                class="font-semibold text-foreground tabular-nums"
                                >{{ statTotal }}</span
                            >
                        </p>
                    </div>
                    <div class="space-y-3" data-test="stats">
                        <StatBar
                            v-for="stat in pokemon.stats"
                            :key="stat.name"
                            :name="stat.name"
                            :value="stat.value"
                            :color="accent"
                        />
                    </div>
                </section>

                <section
                    class="animate-fade-up rounded-3xl border bg-card p-6 shadow-sm"
                    style="--delay: 140ms"
                    aria-labelledby="abilities-heading"
                >
                    <h2 id="abilities-heading" class="mb-4 text-lg font-bold">
                        Abilities
                    </h2>
                    <AbilityList
                        :abilities="pokemon.abilities"
                        :effects="abilityEffects"
                    />
                </section>

                <section
                    class="animate-fade-up rounded-3xl border bg-card p-6 shadow-sm lg:col-span-2"
                    style="--delay: 200ms"
                    aria-labelledby="evolution-heading"
                >
                    <h2 id="evolution-heading" class="mb-4 text-lg font-bold">
                        Evolution chain
                    </h2>
                    <Deferred data="evolution">
                        <template #fallback>
                            <div
                                class="flex flex-wrap items-center gap-3"
                                aria-busy="true"
                                data-test="evolution-skeleton"
                            >
                                <Skeleton class="h-36 w-28 rounded-2xl" />
                                <Skeleton class="h-5 w-5" />
                                <Skeleton class="h-36 w-28 rounded-2xl" />
                                <Skeleton class="h-5 w-5" />
                                <Skeleton class="h-36 w-28 rounded-2xl" />
                            </div>
                        </template>
                        <template #rescue>
                            <ErrorState
                                inline
                                retryable
                                title="Couldn't load the evolution chain"
                                message="The Pokémon service didn't answer in time."
                                :on-retry="retryEvolution"
                            />
                        </template>
                        <p
                            v-if="doesNotEvolve"
                            class="text-sm text-muted-foreground"
                            data-test="no-evolution"
                        >
                            {{ pokemon.name }} doesn't evolve.
                        </p>
                        <div v-else class="overflow-x-auto pb-2">
                            <EvolutionChain
                                v-if="evolution"
                                :node="evolution"
                                :current-id="pokemon.id"
                                class="w-fit min-w-full justify-center"
                            />
                        </div>
                    </Deferred>
                </section>

                <section
                    class="animate-fade-up rounded-3xl border bg-card p-6 shadow-sm lg:col-span-2"
                    style="--delay: 260ms"
                    aria-labelledby="notes-heading"
                >
                    <h2 id="notes-heading" class="mb-4 text-lg font-bold">
                        My notes
                    </h2>
                    <NoteEditor
                        :pokemon-id="pokemon.id"
                        :pokemon-name="pokemon.name"
                        :note="note"
                    />
                </section>
            </div>
        </div>
    </div>
</template>
