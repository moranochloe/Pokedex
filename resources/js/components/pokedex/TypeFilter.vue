<script setup lang="ts">
import { typeStyle } from '@/lib/pokemonTypes';
import { cn } from '@/lib/utils';

const model = defineModel<string | null>({ required: true });

withDefaults(
    defineProps<{
        types: string[];
        /** `lg` gives touch-sized chips (the mobile filter sheet). */
        size?: 'md' | 'lg';
    }>(),
    { size: 'md' },
);

const chip =
    'inline-flex items-center gap-2 rounded-full border px-3.5 text-sm font-medium outline-none transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/60';
</script>

<template>
    <div
        role="group"
        aria-label="Filter by type"
        class="flex flex-wrap gap-2"
        data-test="type-filter"
    >
        <button
            type="button"
            :aria-pressed="model === null"
            :class="
                cn(
                    chip,
                    size === 'lg' ? 'h-11' : 'h-9',
                    model === null
                        ? 'border-transparent bg-foreground text-background'
                        : 'bg-background hover:bg-accent',
                )
            "
            @click="model = null"
        >
            All types
        </button>
        <button
            v-for="type in types"
            :key="type"
            type="button"
            :aria-pressed="model === type"
            :class="
                cn(
                    chip,
                    size === 'lg' ? 'h-11' : 'h-9',
                    model === type
                        ? 'border-transparent shadow-sm'
                        : 'bg-background hover:bg-accent',
                )
            "
            :style="
                model === type
                    ? {
                          backgroundColor: typeStyle(type).bg,
                          color: typeStyle(type).text,
                      }
                    : undefined
            "
            :data-test="`type-chip-${type}`"
            @click="model = model === type ? null : type"
        >
            <span
                class="size-2.5 rounded-full ring-1 ring-black/10"
                :style="{ backgroundColor: typeStyle(type).bg }"
                aria-hidden="true"
            />
            {{ typeStyle(type).label }}
        </button>
    </div>
</template>
