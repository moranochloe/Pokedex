<script setup lang="ts">
import { Search, X } from '@lucide/vue';
import { Input } from '@/components/ui/input';

const model = defineModel<string>({ required: true });

withDefaults(defineProps<{ placeholder?: string }>(), {
    placeholder: 'Name or number',
});
</script>

<template>
    <div class="relative">
        <Search
            class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-muted-foreground"
            aria-hidden="true"
        />
        <Input
            :model-value="model"
            type="search"
            inputmode="search"
            enterkeyhint="search"
            autocomplete="off"
            spellcheck="false"
            maxlength="50"
            aria-label="Search Pokémon by name or number"
            :placeholder="placeholder"
            class="h-12 rounded-xl bg-background pr-12 pl-12 text-base shadow-sm [&::-webkit-search-cancel-button]:hidden"
            data-test="search-input"
            @update:model-value="model = String($event)"
        />
        <button
            v-if="model"
            type="button"
            class="absolute top-1/2 right-0.5 flex size-11 -translate-y-1/2 items-center justify-center rounded-full text-muted-foreground outline-none hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/60"
            aria-label="Clear search"
            data-test="search-clear"
            @click="model = ''"
        >
            <X class="size-5" aria-hidden="true" />
        </button>
    </div>
</template>
