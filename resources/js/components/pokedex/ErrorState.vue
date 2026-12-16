<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CloudOff, Home, RefreshCw } from '@lucide/vue';
import { ref } from 'vue';
import PokeballLogo from '@/components/pokedex/PokeballLogo.vue';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';
import { index as pokedexIndex } from '@/routes/pokedex';

const props = withDefaults(
    defineProps<{
        title: string;
        message: string;
        /** Shown above the title, e.g. the HTTP status. */
        status?: number;
        /** Offer a "Try again" button that reloads the current page. */
        retryable?: boolean;
        /** Compact variant for failures inside a page (a section), not a full-page error. */
        inline?: boolean;
        /** Custom retry (e.g. a partial reload); defaults to reloading the page. */
        onRetry?: () => void;
    }>(),
    { retryable: false, inline: false },
);

const retrying = ref(false);

function retry() {
    if (props.onRetry) {
        props.onRetry();

        return;
    }

    retrying.value = true;
    router.reload({ onFinish: () => (retrying.value = false) });
}
</script>

<template>
    <div
        v-if="inline"
        class="flex flex-col items-start gap-3 rounded-xl border border-destructive/30 bg-destructive/5 p-4 sm:flex-row sm:items-center"
        role="alert"
    >
        <CloudOff class="size-5 shrink-0 text-destructive" aria-hidden="true" />
        <div class="flex-1 text-sm">
            <p class="font-medium">{{ title }}</p>
            <p class="text-muted-foreground">{{ message }}</p>
        </div>
        <Button
            v-if="retryable"
            variant="outline"
            size="sm"
            class="min-h-11 sm:min-h-8"
            :disabled="retrying"
            @click="retry"
        >
            <RefreshCw :class="{ 'animate-spin': retrying }" />
            Try again
        </Button>
    </div>

    <section
        v-else
        class="relative mx-auto flex max-w-xl flex-col items-center gap-6 px-4 py-20 text-center"
        role="alert"
    >
        <div class="relative">
            <PokeballLogo
                class="size-24 animate-wobble drop-shadow-lg"
                aria-hidden="true"
            />
        </div>
        <div class="space-y-2">
            <p
                v-if="status"
                class="text-sm font-semibold tracking-[0.2em] text-primary uppercase"
            >
                Error {{ status }}
            </p>
            <h1 class="text-3xl font-bold tracking-tight text-balance">
                {{ title }}
            </h1>
            <p class="text-pretty text-muted-foreground">{{ message }}</p>
        </div>
        <div class="flex flex-wrap justify-center gap-3">
            <Button
                v-if="retryable"
                size="lg"
                class="min-h-11"
                :disabled="retrying"
                @click="retry"
            >
                <RefreshCw :class="{ 'animate-spin': retrying }" />
                Try again
            </Button>
            <Button
                as-child
                :variant="retryable ? 'outline' : 'default'"
                size="lg"
                class="min-h-11"
            >
                <Link :href="pokedexIndex()">Browse the Pokédex</Link>
            </Button>
            <Button as-child variant="ghost" size="lg" class="min-h-11">
                <Link :href="home()"><Home /> Home</Link>
            </Button>
        </div>
    </section>
</template>
