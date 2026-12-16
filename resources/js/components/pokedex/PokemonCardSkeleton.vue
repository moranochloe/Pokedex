<script setup lang="ts">
import { Skeleton } from '@/components/ui/skeleton';
</script>

<template>
    <div
        class="overflow-hidden rounded-2xl border bg-card shadow-sm"
        aria-hidden="true"
        data-test="pokemon-card-skeleton"
    >
        <Skeleton class="aspect-square w-full shimmer rounded-none" />
        <div class="space-y-2 p-3">
            <Skeleton class="h-5 w-3/4 shimmer" />
            <div class="flex gap-1">
                <Skeleton class="h-4 w-12 shimmer rounded-full" />
                <Skeleton class="h-4 w-12 shimmer rounded-full" />
            </div>
        </div>
    </div>
</template>
