<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { FolderHeart, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import CollectionCard from '@/components/pokedex/CollectionCard.vue';
import CollectionFormDialog from '@/components/pokedex/CollectionFormDialog.vue';
import ConfirmDeleteDialog from '@/components/pokedex/ConfirmDeleteDialog.vue';
import EmptyState from '@/components/pokedex/EmptyState.vue';
import SectionHeading from '@/components/pokedex/SectionHeading.vue';
import { Button } from '@/components/ui/button';
import { destroy } from '@/routes/collections';
import type { CollectionSummary } from '@/types';

defineProps<{
    collections: CollectionSummary[];
}>();

// One dialog instance serves create (no target) and edit (a target).
const formOpen = ref(false);
const editing = ref<CollectionSummary | null>(null);

function openCreate() {
    editing.value = null;
    formOpen.value = true;
}

function openEdit(collection: CollectionSummary) {
    editing.value = collection;
    formOpen.value = true;
}

const deleting = ref<CollectionSummary | null>(null);
const deleteProcessing = ref(false);

const deleteOpen = computed({
    get: () => deleting.value !== null,
    set: (open: boolean) => {
        if (!open) {
            deleting.value = null;
        }
    },
});

function confirmDelete() {
    const target = deleting.value;

    if (!target) {
        return;
    }

    router.delete(destroy.url(target.id), {
        preserveScroll: true,
        onStart: () => (deleteProcessing.value = true),
        onFinish: () => {
            deleteProcessing.value = false;
            deleting.value = null;
        },
    });
}
</script>

<template>
    <Head title="My collections" />

    <div class="bg-brand-glow">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12">
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
            >
                <SectionHeading
                    as="h1"
                    eyebrow="Your teams"
                    title="My collections"
                    description="Group Pokémon into teams, themes or wish lists. Add them from any Pokémon's page."
                    class="animate-fade-up"
                />
                <Button
                    class="min-h-11 shrink-0 self-start sm:self-auto"
                    data-test="new-collection"
                    @click="openCreate"
                >
                    <Plus aria-hidden="true" />
                    New collection
                </Button>
            </div>

            <div
                v-if="collections.length > 0"
                class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
            >
                <CollectionCard
                    v-for="(collection, index) in collections"
                    :key="collection.id"
                    :collection="collection"
                    :index="index"
                    @edit="openEdit(collection)"
                    @delete="deleting = collection"
                />
            </div>
            <EmptyState
                v-else
                :icon="FolderHeart"
                title="No collections yet"
                description="Create your first collection, then add Pokémon to it from their detail pages."
                class="mt-8"
            >
                <Button
                    class="min-h-11"
                    data-test="empty-create"
                    @click="openCreate"
                >
                    <Plus aria-hidden="true" />
                    Create a collection
                </Button>
            </EmptyState>
        </div>
    </div>

    <CollectionFormDialog v-model:open="formOpen" :collection="editing" />

    <ConfirmDeleteDialog
        v-model:open="deleteOpen"
        :title="`Delete “${deleting?.name ?? ''}”?`"
        description="The collection will be removed. The Pokémon in it stay in the Pokédex and your favorites."
        confirm-label="Delete collection"
        :processing="deleteProcessing"
        @confirm="confirmDelete"
    />
</template>
