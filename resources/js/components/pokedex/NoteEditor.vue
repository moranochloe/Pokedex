<script setup lang="ts">
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { LogIn, Save, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ConfirmDeleteDialog from '@/components/pokedex/ConfirmDeleteDialog.vue';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import { login } from '@/routes';
import { destroy, upsert } from '@/routes/notes';
import type { PokemonNote } from '@/types';

const MAX = 2000;

const props = defineProps<{
    pokemonId: number;
    pokemonName: string;
    note: PokemonNote | null;
}>();

const page = usePage();
const signedIn = computed(() => !!page.props.auth.user);

const form = useForm({ body: props.note?.body ?? '' });
const saved = computed(() => props.note?.body ?? '');
const dirty = computed(() => form.body !== saved.value);
const remaining = computed(() => MAX - form.body.length);
const tooLong = computed(() => remaining.value < 0);
const blank = computed(() => form.body.trim() === '');
const savedAt = computed(() => formatDate(props.note?.updated_at ?? null));

// After a save or delete the server's copy is the truth; make it the new baseline.
watch(saved, (body) => form.defaults({ body }).reset());

function save() {
    if (!dirty.value || blank.value || tooLong.value || form.processing) {
        return;
    }

    form.put(upsert.url(props.pokemonId), {
        preserveScroll: true,
        preserveState: true,
        only: ['note'],
    });
}

const confirming = ref(false);
const deleting = ref(false);

function remove() {
    router.delete(destroy.url(props.pokemonId), {
        preserveScroll: true,
        preserveState: true,
        only: ['note'],
        onStart: () => (deleting.value = true),
        onSuccess: () => (confirming.value = false),
        onFinish: () => (deleting.value = false),
    });
}
</script>

<template>
    <div v-if="!signedIn" class="space-y-3 text-sm" data-test="note-guest">
        <p class="text-muted-foreground">
            Keep your own thoughts on {{ pokemonName }}: favorite moves, where
            you caught it, team ideas. Notes are private to your account.
        </p>
        <Button as-child class="min-h-11">
            <Link :href="login()"><LogIn /> Log in to write notes</Link>
        </Button>
    </div>

    <form v-else class="space-y-3" @submit.prevent="save">
        <label :for="`note-${pokemonId}`" class="sr-only">
            Your note on {{ pokemonName }}
        </label>
        <textarea
            :id="`note-${pokemonId}`"
            v-model="form.body"
            rows="5"
            :placeholder="`Write something about ${pokemonName}…`"
            :aria-invalid="tooLong || !!form.errors.body"
            aria-describedby="note-help"
            class="w-full resize-y rounded-xl border border-input bg-transparent px-3 py-2.5 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:bg-input/30"
            data-test="note-body"
        />
        <div
            id="note-help"
            class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-xs text-muted-foreground"
        >
            <span v-if="form.errors.body" class="text-destructive" role="alert">
                {{ form.errors.body }}
            </span>
            <span v-else-if="savedAt && !dirty">Saved {{ savedAt }}</span>
            <span v-else-if="dirty">Unsaved changes</span>
            <span v-else>Private to you</span>
            <span
                :class="tooLong ? 'font-semibold text-destructive' : ''"
                aria-live="polite"
                data-test="note-counter"
            >
                {{ form.body.length.toLocaleString() }} /
                {{ MAX.toLocaleString() }}
            </span>
        </div>
        <div class="flex flex-wrap gap-2">
            <Button
                type="submit"
                class="min-h-11"
                :disabled="!dirty || blank || tooLong || form.processing"
                data-test="note-save"
            >
                <Save />
                {{ note ? 'Save changes' : 'Save note' }}
            </Button>
            <Button
                v-if="note"
                type="button"
                variant="ghost"
                class="min-h-11 text-destructive hover:bg-destructive/10 hover:text-destructive"
                data-test="note-delete"
                @click="confirming = true"
            >
                <Trash2 />
                Delete note
            </Button>
        </div>

        <ConfirmDeleteDialog
            v-model:open="confirming"
            title="Delete this note?"
            :description="`Your note on ${pokemonName} will be permanently removed.`"
            confirm-label="Delete note"
            :processing="deleting"
            @confirm="remove"
        />
    </form>
</template>
