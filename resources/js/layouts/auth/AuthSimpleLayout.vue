<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import PokeballLogo from '@/components/pokedex/PokeballLogo.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="relative flex min-h-svh flex-col items-center justify-center gap-6 overflow-hidden bg-muted/40 bg-brand-glow px-4 py-10"
    >
        <PokeballLogo
            class="pointer-events-none absolute -right-24 -bottom-24 size-[26rem] opacity-[0.05]"
            aria-hidden="true"
        />

        <div class="relative w-full max-w-md space-y-4">
            <Link
                :href="home()"
                class="-ml-2 inline-flex min-h-11 items-center gap-1.5 rounded-lg px-2 text-sm text-muted-foreground transition-colors outline-none hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/60"
                data-test="auth-back-home"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
                Back to the Pokédex
            </Link>

            <!-- Taller inputs and buttons inside the card keep every control at least 44px. -->
            <div
                class="animate-fade-up rounded-2xl border bg-card p-6 shadow-xl shadow-primary/5 sm:p-8 [&_button[type=submit]]:h-11 [&_form_a]:inline-flex [&_form_a]:min-h-11 [&_form_a]:items-center [&_input:not([type=checkbox])]:h-11"
            >
                <div class="flex flex-col gap-8">
                    <div class="flex flex-col items-center gap-4">
                        <Link
                            :href="home()"
                            class="flex flex-col items-center gap-3 rounded-lg outline-none focus-visible:ring-[3px] focus-visible:ring-ring/60"
                        >
                            <PokeballLogo
                                class="size-12 animate-wobble drop-shadow-sm"
                                aria-hidden="true"
                            />
                            <span class="text-xl font-extrabold tracking-tight">
                                Poké<span class="text-primary">dex</span>
                            </span>
                            <span class="sr-only">Pokédex home</span>
                        </Link>
                        <div class="space-y-2 text-center">
                            <h1 class="text-2xl font-bold tracking-tight">
                                {{ title }}
                            </h1>
                            <p
                                class="text-center text-sm text-balance text-muted-foreground"
                            >
                                {{ description }}
                            </p>
                        </div>
                    </div>
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
