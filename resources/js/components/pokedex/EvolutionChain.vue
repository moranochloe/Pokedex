<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import { dexNumber } from '@/lib/pokemonTypes';
import { show } from '@/routes/pokedex';
import type { EvolutionNode } from '@/types';

/**
 * One evolution stage and, to its right (below on phones), everything it
 * evolves into. Branching chains (Eevee) stack their branches in a column.
 */
const props = defineProps<{
    node: EvolutionNode;
    /** The Pokémon whose page this is; highlighted and not linked. */
    currentId: number;
}>();

// Many final forms (Eevee has eight) read better as a grid than as one tall column.
const compact = computed(
    () =>
        props.node.children.length > 3 &&
        props.node.children.every((child) => child.children.length === 0),
);
</script>

<template>
    <div class="flex flex-col items-center gap-2 md:flex-row md:gap-3">
        <component
            :is="node.id === currentId ? 'div' : Link"
            v-bind="node.id === currentId ? {} : { href: show(node.id) }"
            :aria-current="node.id === currentId ? 'page' : undefined"
            :class="
                cn(
                    'flex w-28 flex-col items-center gap-1 rounded-2xl border bg-card p-2 text-center transition-colors outline-none',
                    node.id === currentId
                        ? 'border-primary bg-primary/5 ring-2 ring-primary/30'
                        : 'hover:border-primary/50 hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/60',
                )
            "
            data-test="evolution-node"
        >
            <img
                :src="node.artwork"
                alt=""
                width="475"
                height="475"
                loading="lazy"
                decoding="async"
                class="size-20 object-contain"
            />
            <span class="text-xs text-muted-foreground tabular-nums">{{
                dexNumber(node.id)
            }}</span>
            <span class="text-sm leading-tight font-semibold">{{
                node.name
            }}</span>
        </component>

        <template v-if="node.children.length > 0">
            <ChevronDown
                class="size-5 shrink-0 text-muted-foreground md:hidden"
                aria-hidden="true"
            />
            <ChevronRight
                class="hidden size-5 shrink-0 text-muted-foreground md:block"
                aria-hidden="true"
            />
            <div
                :class="
                    compact
                        ? 'grid grid-cols-2 gap-3 sm:grid-cols-4'
                        : 'flex flex-col gap-3'
                "
            >
                <EvolutionChain
                    v-for="child in node.children"
                    :key="child.id"
                    :node="child"
                    :current-id="currentId"
                />
            </div>
        </template>
    </div>
</template>
