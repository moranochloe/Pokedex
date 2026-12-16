<script setup lang="ts">
import { Deferred, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ErrorState from '@/components/pokedex/ErrorState.vue';
import { Skeleton } from '@/components/ui/skeleton';
import { headline } from '@/lib/format';
import type { PokemonAbility } from '@/types';

/**
 * Ability names come with the Pokémon; their descriptions load afterwards
 * (deferred) so a slow or failing lookup never hides the names.
 */
defineProps<{
    abilities: PokemonAbility[];
    effects?: Record<string, string | null>;
}>();

const page = usePage();
const failed = computed(() =>
    (page.rescuedProps ?? []).includes('abilityEffects'),
);

function retry() {
    router.reload({ only: ['abilityEffects'] });
}
</script>

<template>
    <div class="space-y-4">
        <ul class="space-y-4" data-test="abilities">
            <li v-for="ability in abilities" :key="ability.name">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold">{{
                        headline(ability.name)
                    }}</span>
                    <span
                        v-if="ability.hidden"
                        class="rounded-full bg-muted px-2 py-0.5 text-[10px] font-semibold tracking-wide text-muted-foreground uppercase"
                    >
                        Hidden
                    </span>
                </div>
                <div class="mt-1 min-h-5 text-sm text-muted-foreground">
                    <Deferred data="abilityEffects">
                        <template #fallback>
                            <Skeleton class="h-4 w-full max-w-sm" />
                        </template>
                        <template #rescue>
                            <span>Description unavailable.</span>
                        </template>
                        {{
                            effects?.[ability.name] ??
                            'No description available.'
                        }}
                    </Deferred>
                </div>
            </li>
        </ul>

        <ErrorState
            v-if="failed"
            inline
            retryable
            title="Couldn't load ability descriptions"
            message="The Pokémon service didn't answer in time."
            :on-retry="retry"
        />
    </div>
</template>
