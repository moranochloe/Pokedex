<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, FolderMinus, Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import CollectionFormDialog from '@/components/pokedex/CollectionFormDialog.vue';
import ConfirmDeleteDialog from '@/components/pokedex/ConfirmDeleteDialog.vue';
import EmptyState from '@/components/pokedex/EmptyState.vue';
import PokemonCardView from '@/components/pokedex/PokemonCard.vue';
import PokemonGrid from '@/components/pokedex/PokemonGrid.vue';
import { Button } from '@/components/ui/button';
import { destroy, index } from '@/routes/collections';
import { destroy as removeFromCollection } from '@/routes/collections/pokemon';
import { index as pokedex } from '@/routes/pokedex';
import type { CollectionDetail, PokemonCard } from '@/types';

const props = defineProps<{
    collection: CollectionDetail;
    pokemon: PokemonCard[];
}>();

const editOpen = ref(false);
const deleteOpen = ref(false);
const deleteProcessing = ref(false);

function confirmDelete() {
    router.delete(destroy.url(props.collection.id), {
        onStart: () => (deleteProcessing.value = true),
        onFinish: () => {
            deleteProcessing.value = false;
            deleteOpen.value = false;
        },
    });
}

// Pokémon being removed right now; stops a double-click sending two requests.
const removing = ref<Set<number>>(new Set());

function remove(pokemon: PokemonCard) {
    if (removing.value.has(pokemon.id)) {
        return;
    }

    removing.value = new Set(removing.value).add(pokemon.id);

    router.delete(
        removeFromCollection.url({
            collection: props.collection.id,
            pokemonId: pokemon.id,
        }),
        {
            preserveScroll: true,
            only: ['pokemon'],
            onFinish: () => {
                const next = new Set(removing.value);
                next.delete(pokemon.id);
                removing.value = next;
            },
        },
    );
}
</script>

<template>
    <Head :title="collection.name" />

    <div class="bg-brand-glow">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12">
            <Link
                :href="index()"
                class="-ml-2 inline-flex min-h-11 items-center gap-1 rounded-lg px-2 text-sm text-muted-foreground transition-colors outline-none hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/60"
                data-test="back-to-collections"
            >
                <ChevronLeft class="size-4" aria-hidden="true" />
                All collections
            </Link>

            <header
                class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="min-w-0 space-y-2">
                    <p
                        class="text-xs font-semibold tracking-[0.18em] text-primary uppercase"
                    >
                        Collection
                    </p>
                    <h1
                        class="text-2xl font-bold tracking-tight text-balance [overflow-wrap:anywhere] sm:text-3xl"
                        data-test="collection-title"
                    >
                        {{ collection.name }}
                    </h1>
                    <p
                        v-if="collection.description"
                        class="max-w-2xl text-base [overflow-wrap:anywhere] whitespace-pre-line text-muted-foreground"
                    >
                        {{ collection.description }}
                    </p>
                    <p
                        class="text-sm font-medium text-muted-foreground tabular-nums"
                        data-test="collection-count"
                    >
                        {{ pokemon.length }} Pokémon
                    </p>
                </div>

                <div class="flex shrink-0 gap-2">
                    <Button
                        variant="outline"
                        class="min-h-11"
                        data-test="edit-collection"
                        @click="editOpen = true"
                    >
                        <Pencil aria-hidden="true" />
                        Edit
                    </Button>
                    <Button
                        variant="outline"
                        class="min-h-11 text-destructive hover:text-destructive"
                        data-test="delete-collection"
                        @click="deleteOpen = true"
                    >
                        <Trash2 aria-hidden="true" />
                        Delete
                    </Button>
                </div>
            </header>

            <PokemonGrid
                v-if="pokemon.length > 0"
                :pokemon="pokemon"
                class="mt-8"
            >
                <template #card="{ pokemon: item, index: position }">
                    <PokemonCardView :pokemon="item" :index="position">
                        <template #actions>
                            <button
                                type="button"
                                class="group/remove inline-flex size-11 items-center justify-center rounded-full outline-none focus-visible:ring-[3px] focus-visible:ring-ring/60"
                                :aria-label="`Remove ${item.name} from ${collection.name}`"
                                :title="`Remove from ${collection.name}`"
                                :disabled="removing.has(item.id)"
                                data-test="remove-from-collection"
                                @click="remove(item)"
                            >
                                <span
                                    class="flex size-9 items-center justify-center rounded-full bg-white/85 text-neutral-700 shadow-sm backdrop-blur-sm transition-colors group-hover/remove:bg-white group-hover/remove:text-destructive dark:bg-black/45 dark:text-neutral-100 dark:group-hover/remove:bg-black/65"
                                >
                                    <FolderMinus
                                        class="size-5"
                                        aria-hidden="true"
                                    />
                                </span>
                            </button>
                        </template>
                    </PokemonCardView>
                </template>
            </PokemonGrid>
            <EmptyState
                v-else
                :icon="FolderMinus"
                title="This collection is empty"
                description="Open any Pokémon and choose “Add to collection” to put it here."
                class="mt-8"
            >
                <Button as-child class="min-h-11">
                    <Link :href="pokedex()" data-test="browse-pokedex">
                        Browse the Pokédex
                    </Link>
                </Button>
            </EmptyState>
        </div>
    </div>

    <CollectionFormDialog v-model:open="editOpen" :collection="collection" />

    <ConfirmDeleteDialog
        v-model:open="deleteOpen"
        :title="`Delete “${collection.name}”?`"
        description="The collection will be removed. The Pokémon in it stay in the Pokédex and your favorites."
        confirm-label="Delete collection"
        :processing="deleteProcessing"
        @confirm="confirmDelete"
    />
</template>
