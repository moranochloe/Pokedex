<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { store, update } from '@/routes/collections';
import type { CollectionDetail } from '@/types';

const NAME_MAX = 60;
const DESCRIPTION_MAX = 500;

const open = defineModel<boolean>('open', { required: true });

const props = defineProps<{
    /** Present when editing; leave out to create a new collection. */
    collection?: CollectionDetail | null;
}>();

const form = useForm({ name: '', description: '' });

// Every time the dialog opens, start from the collection being edited (or blank),
// never from whatever was typed and abandoned last time.
watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    form.clearErrors();
    form.defaults({
        name: props.collection?.name ?? '',
        description: props.collection?.description ?? '',
    });
    form.reset();
});

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    };

    if (props.collection) {
        form.put(update.url(props.collection.id), options);
    } else {
        form.post(store.url(), options);
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md" data-test="collection-form">
            <DialogHeader>
                <DialogTitle>
                    {{ collection ? 'Edit collection' : 'New collection' }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        collection
                            ? 'Rename it or change the description.'
                            : 'Group Pokémon into a team, a theme, or a wish list.'
                    }}
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-4" novalidate @submit.prevent="submit">
                <div class="space-y-2">
                    <label for="collection-name" class="text-sm font-medium">
                        Name
                    </label>
                    <Input
                        id="collection-name"
                        v-model="form.name"
                        :maxlength="NAME_MAX"
                        placeholder="e.g. My Dream Team"
                        autocomplete="off"
                        class="h-11"
                        :aria-invalid="!!form.errors.name"
                        data-test="collection-name"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="space-y-2">
                    <label
                        for="collection-description"
                        class="text-sm font-medium"
                    >
                        Description
                        <span class="font-normal text-muted-foreground">
                            (optional)
                        </span>
                    </label>
                    <textarea
                        id="collection-description"
                        v-model="form.description"
                        rows="3"
                        :maxlength="DESCRIPTION_MAX"
                        placeholder="What is this collection for?"
                        :aria-invalid="!!form.errors.description"
                        class="w-full resize-y rounded-xl border border-input bg-transparent px-3 py-2.5 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:bg-input/30"
                        data-test="collection-description"
                    />
                    <div class="flex items-start justify-between gap-3">
                        <InputError :message="form.errors.description" />
                        <span
                            class="ml-auto text-xs text-muted-foreground tabular-nums"
                        >
                            {{ form.description.length }} /
                            {{ DESCRIPTION_MAX }}
                        </span>
                    </div>
                </div>

                <DialogFooter class="gap-2 sm:gap-0">
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11"
                        :disabled="form.processing"
                        @click="open = false"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="submit"
                        class="min-h-11"
                        :disabled="form.processing || form.name.trim() === ''"
                        data-test="collection-submit"
                    >
                        {{ collection ? 'Save changes' : 'Create collection' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
