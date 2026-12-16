<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Check, FolderPlus, Plus } from '@lucide/vue';
import { reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { login } from '@/routes';
import { store as createCollection } from '@/routes/collections';
import {
    destroy as removeFromCollection,
    store as addToCollection,
} from '@/routes/collections/pokemon';
import type { CollectionMembership } from '@/types';

const props = defineProps<{
    pokemonId: number;
    pokemonName: string;
    collections: CollectionMembership[];
}>();

const page = usePage();
const open = ref(false);

// Membership shown immediately on click, until the server answers.
const optimistic = reactive<Record<number, boolean>>({});

const isMember = (collection: CollectionMembership) =>
    optimistic[collection.id] ?? collection.has_pokemon;

function openPicker() {
    if (!page.props.auth.user) {
        router.visit(login());

        return;
    }

    open.value = true;
}

function toggle(collection: CollectionMembership) {
    // One request per collection at a time: a second click would race the first.
    if (collection.id in optimistic) {
        return;
    }

    const next = !isMember(collection);
    optimistic[collection.id] = next;

    const options = {
        preserveScroll: true,
        preserveState: true,
        only: ['collections'],
        onError: () => toast.error('Could not update that collection.'),
        onFinish: () => {
            delete optimistic[collection.id];
        },
    };

    if (next) {
        router.post(
            addToCollection.url(collection.id),
            { pokemon_id: props.pokemonId },
            options,
        );
    } else {
        router.delete(
            removeFromCollection.url({
                collection: collection.id,
                pokemonId: props.pokemonId,
            }),
            options,
        );
    }
}

const form = useForm({ name: '' });

function create() {
    form.transform((data) => ({
        name: data.name,
        // Creating from here also drops this Pokémon straight in.
        pokemon_id: props.pokemonId,
    })).post(createCollection.url(), {
        preserveScroll: true,
        preserveState: true,
        only: ['collections'],
        onSuccess: () => form.reset('name'),
    });
}
</script>

<template>
    <Button
        type="button"
        variant="outline"
        class="min-h-11 rounded-full"
        data-test="open-collection-picker"
        @click="openPicker"
    >
        <FolderPlus />
        Add to collection
    </Button>

    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md" data-test="collection-picker">
            <DialogHeader>
                <DialogTitle>Add {{ pokemonName }} to a collection</DialogTitle>
                <DialogDescription>
                    Tap a collection to add or remove {{ pokemonName }}.
                </DialogDescription>
            </DialogHeader>

            <ul
                v-if="collections.length > 0"
                class="-mx-1 max-h-64 space-y-1 overflow-y-auto px-1"
            >
                <li v-for="collection in collections" :key="collection.id">
                    <button
                        type="button"
                        :aria-pressed="isMember(collection)"
                        :class="
                            cn(
                                'flex min-h-11 w-full items-center gap-3 rounded-lg border px-3 text-left text-sm font-medium transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/60',
                                isMember(collection)
                                    ? 'border-primary/40 bg-primary/5'
                                    : 'hover:bg-accent',
                            )
                        "
                        data-test="collection-toggle"
                        @click="toggle(collection)"
                    >
                        <span
                            :class="
                                cn(
                                    'flex size-5 shrink-0 items-center justify-center rounded-full border',
                                    isMember(collection)
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'border-input',
                                )
                            "
                        >
                            <Check
                                v-if="isMember(collection)"
                                class="size-3.5"
                                aria-hidden="true"
                            />
                        </span>
                        <span class="min-w-0 flex-1 truncate">{{
                            collection.name
                        }}</span>
                    </button>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                You don't have any collections yet. Create your first one below.
            </p>

            <form class="space-y-2 border-t pt-4" @submit.prevent="create">
                <label for="new-collection" class="text-sm font-medium">
                    New collection
                </label>
                <div class="flex gap-2">
                    <Input
                        id="new-collection"
                        v-model="form.name"
                        maxlength="60"
                        placeholder="e.g. My Dream Team"
                        autocomplete="off"
                        class="h-11"
                        :aria-invalid="!!form.errors.name"
                        data-test="new-collection-name"
                    />
                    <Button
                        type="submit"
                        class="min-h-11"
                        :disabled="form.processing || form.name.trim() === ''"
                        data-test="new-collection-submit"
                    >
                        <Plus />
                        Create
                    </Button>
                </div>
                <InputError :message="form.errors.name" />
            </form>
        </DialogContent>
    </Dialog>
</template>
