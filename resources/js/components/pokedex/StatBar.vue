<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { MAX_BASE_STAT, statLabel } from '@/lib/format';

const props = defineProps<{
    name: string;
    value: number;
    /** Bar colour; the page passes the Pokémon's primary type colour. */
    color: string;
}>();

const percent = computed(() =>
    Math.min(100, Math.round((props.value / MAX_BASE_STAT) * 100)),
);

// Start empty and grow on mount so the bars animate in (no-op for reduced motion).
const grown = ref(false);

onMounted(() => requestAnimationFrame(() => (grown.value = true)));
</script>

<template>
    <div class="grid grid-cols-[4.5rem_2.5rem_1fr] items-center gap-3 text-sm">
        <span class="text-muted-foreground">{{ statLabel(name) }}</span>
        <span class="font-semibold tabular-nums">{{ value }}</span>
        <div
            class="h-2.5 overflow-hidden rounded-full bg-muted"
            role="meter"
            :aria-label="statLabel(name)"
            aria-valuemin="0"
            :aria-valuemax="MAX_BASE_STAT"
            :aria-valuenow="value"
        >
            <div
                class="h-full rounded-full transition-[width] duration-700 ease-out motion-reduce:transition-none"
                :style="{
                    width: grown ? `${percent}%` : '0%',
                    backgroundColor: color,
                }"
            />
        </div>
    </div>
</template>
