<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { EllipsisVertical, Pencil, Trash2 } from '@lucide/vue';
import PokeballLogo from '@/components/pokedex/PokeballLogo.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { show } from '@/routes/collections';
import type { CollectionSummary } from '@/types';

withDefaults(
    defineProps<{
        collection: CollectionSummary;
        /** Position in the grid; staggers the entrance animation. */
        index?: number;
    }>(),
    { index: 0 },
);

defineEmits<{ edit: []; delete: [] }>();
</script>

<template>
    <article
        class="group relative animate-fade-up"
        :style="{ '--delay': `${Math.min(index, 11) * 40}ms` }"
        data-test="collection-card"
    >
        <Link
            :href="show(collection.id)"
            class="block card-lift overflow-hidden rounded-2xl border bg-card shadow-sm outline-none focus-visible:ring-[3px] focus-visible:ring-ring/60"
        >
            <!-- 2×2 artwork preview; empty cells keep the grid shape. -->
            <div
                class="grid aspect-[16/9] grid-cols-2 grid-rows-2 gap-px bg-border"
                aria-hidden="true"
            >
                <div
                    v-for="slot in 4"
                    :key="slot"
                    class="relative flex items-center justify-center overflow-hidden bg-muted"
                >
                    <img
                        v-if="collection.preview[slot - 1]"
                        :src="collection.preview[slot - 1]"
                        alt=""
                        width="475"
                        height="475"
                        loading="lazy"
                        decoding="async"
                        class="size-full object-contain p-1"
                    />
                    <PokeballLogo v-else class="size-1/2 opacity-20" />
                </div>
            </div>
            <div class="space-y-1 p-4">
                <h3 class="truncate pr-10 text-base font-semibold">
                    {{ collection.name }}
                </h3>
                <p
                    v-if="collection.description"
                    class="line-clamp-2 text-sm text-muted-foreground"
                >
                    {{ collection.description }}
                </p>
                <p
                    class="text-xs font-medium text-muted-foreground tabular-nums"
                >
                    {{ collection.pokemon_count }}
                    Pokémon
                </p>
            </div>
        </Link>

        <DropdownMenu>
            <DropdownMenuTrigger as-child>
                <Button
                    variant="ghost"
                    size="icon"
                    class="absolute right-1 bottom-2 size-11 rounded-full"
                    :aria-label="`Actions for ${collection.name}`"
                    data-test="collection-actions"
                >
                    <EllipsisVertical aria-hidden="true" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" class="w-44">
                <DropdownMenuItem
                    class="min-h-11 sm:min-h-8"
                    data-test="collection-edit"
                    @select="$emit('edit')"
                >
                    <Pencil aria-hidden="true" />
                    Edit
                </DropdownMenuItem>
                <DropdownMenuItem
                    variant="destructive"
                    class="min-h-11 sm:min-h-8"
                    data-test="collection-delete"
                    @select="$emit('delete')"
                >
                    <Trash2 aria-hidden="true" />
                    Delete
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    </article>
</template>
