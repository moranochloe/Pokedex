<script setup lang="ts">
import { computed } from 'vue';
import { typeStyle } from '@/lib/pokemonTypes';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        type: string;
        size?: 'sm' | 'md' | 'lg';
    }>(),
    { size: 'sm' },
);

const style = computed(() => typeStyle(props.type));
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex items-center rounded-full font-semibold tracking-wide whitespace-nowrap uppercase shadow-sm',
                size === 'sm' && 'px-2 py-0.5 text-[10px]',
                size === 'md' && 'px-3 py-1 text-xs',
                size === 'lg' && 'px-4 py-1.5 text-sm',
            )
        "
        :style="{ backgroundColor: style.bg, color: style.text }"
        data-test="type-badge"
    >
        {{ style.label }}
    </span>
</template>
