<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { DatabaseZap, RefreshCw } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';

const retrying = ref(false);

function retry() {
    retrying.value = true;
    router.reload({
        headers: { 'X-Pokedex-Retry': '1' },
        onFinish: () => (retrying.value = false),
    });
}
</script>

<template>
    <div
        class="border-b border-amber-300/60 bg-amber-50 text-amber-950 dark:border-amber-400/20 dark:bg-amber-950/40 dark:text-amber-100"
        role="status"
        data-test="api-status-banner"
    >
        <div
            class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-3 gap-y-2 px-4 py-2 text-sm"
        >
            <DatabaseZap class="size-4 shrink-0" aria-hidden="true" />
            <p class="min-w-0 flex-1">
                <span class="font-semibold">Showing saved data.</span>
                The Pokémon service is unreachable right now, so some details
                may be out of date.
            </p>
            <Button
                variant="ghost"
                size="sm"
                class="min-h-11 text-amber-950 hover:bg-amber-200/60 sm:min-h-8 dark:text-amber-100 dark:hover:bg-amber-400/10"
                :disabled="retrying"
                @click="retry"
            >
                <RefreshCw :class="{ 'animate-spin': retrying }" />
                Retry
            </Button>
        </div>
    </div>
</template>
