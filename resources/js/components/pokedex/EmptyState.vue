<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import { SearchX } from '@lucide/vue';
import PokeballLogo from '@/components/pokedex/PokeballLogo.vue';

// No `withDefaults` for the icon: Vue cannot infer a runtime type for an imported alias, so it
// would call a function default as a factory (`SearchX(props)`) and crash. Fall back in the template.
defineProps<{
    title: string;
    description?: string;
    icon?: LucideIcon;
}>();
</script>

<template>
    <div
        class="relative flex flex-col items-center gap-4 overflow-hidden rounded-2xl border border-dashed bg-muted/40 px-6 py-14 text-center"
        role="status"
    >
        <PokeballLogo
            class="pointer-events-none absolute -right-8 -bottom-8 size-40 opacity-[0.06]"
            aria-hidden="true"
        />
        <div
            class="flex size-14 items-center justify-center rounded-full bg-primary/10 text-primary"
        >
            <component
                :is="icon ?? SearchX"
                class="size-7"
                aria-hidden="true"
            />
        </div>
        <div class="space-y-1">
            <h3 class="text-lg font-semibold">{{ title }}</h3>
            <p
                v-if="description"
                class="mx-auto max-w-md text-sm text-pretty text-muted-foreground"
            >
                {{ description }}
            </p>
        </div>
        <div v-if="$slots.default" class="flex flex-wrap justify-center gap-2">
            <slot />
        </div>
    </div>
</template>
