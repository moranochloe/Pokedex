<script setup lang="ts">
withDefaults(
    defineProps<{
        title: string;
        eyebrow?: string;
        description?: string;
        /** Heading level to render, so pages keep a sensible outline. */
        as?: 'h1' | 'h2' | 'h3';
        /** `id` for the heading element, so a section can point `aria-labelledby` at it. */
        headingId?: string;
        align?: 'left' | 'center';
    }>(),
    { as: 'h2', align: 'left' },
);
</script>

<template>
    <div
        class="flex flex-col gap-2"
        :class="align === 'center' ? 'items-center text-center' : 'items-start'"
    >
        <p
            v-if="eyebrow"
            class="text-xs font-semibold tracking-[0.18em] text-primary uppercase"
        >
            {{ eyebrow }}
        </p>
        <component
            :is="as"
            :id="headingId"
            class="text-2xl font-bold tracking-tight text-balance sm:text-3xl"
        >
            {{ title }}
        </component>
        <p
            v-if="description"
            class="max-w-2xl text-base text-pretty text-muted-foreground"
        >
            {{ description }}
        </p>
    </div>
</template>
