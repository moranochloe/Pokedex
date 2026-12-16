<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Heart } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import { cn } from '@/lib/utils';
import { login } from '@/routes';
import { destroy, store } from '@/routes/favorites';

const props = withDefaults(
    defineProps<{
        pokemonId: number;
        /** The Pokémon's name, for the button's accessible label. */
        label?: string;
        /** `overlay` floats on card artwork; `solid` sits on the page background. */
        variant?: 'overlay' | 'solid';
        /** Limit the reload after toggling to these props (the detail page does this). */
        only?: string[];
        /** Show "Add to favorites" / "Favorited" next to the heart (pill button). */
        showLabel?: boolean;
    }>(),
    { label: 'this Pokémon', variant: 'overlay', showLabel: false },
);

const page = usePage();

// Shown immediately on click; cleared once the server answers so the real state takes over.
const optimistic = ref<boolean | null>(null);
const popKey = ref(0);

const isFavorite = computed(
    () => optimistic.value ?? page.props.favoriteIds.includes(props.pokemonId),
);

function toggle() {
    if (!page.props.auth.user) {
        router.visit(login());

        return;
    }

    // A second click while one is in flight would race the first; ignore it.
    if (optimistic.value !== null) {
        return;
    }

    const next = !isFavorite.value;
    optimistic.value = next;

    if (next) {
        popKey.value++;
    }

    const options = {
        preserveScroll: true,
        preserveState: true,
        ...(props.only ? { only: props.only } : {}),
        onError: () => toast.error('Could not update your favorites.'),
        onFinish: () => {
            optimistic.value = null;
        },
    };

    if (next) {
        router.post(store.url(), { pokemon_id: props.pokemonId }, options);
    } else {
        router.delete(destroy.url(props.pokemonId), options);
    }
}
</script>

<template>
    <button
        type="button"
        :aria-pressed="isFavorite"
        :aria-label="
            isFavorite
                ? `Remove ${label} from favorites`
                : `Add ${label} to favorites`
        "
        :class="
            cn(
                'group/fav inline-flex items-center justify-center rounded-full outline-none focus-visible:ring-[3px] focus-visible:ring-ring/60',
                showLabel
                    ? 'h-11 gap-1 border bg-background pr-4 pl-1 shadow-xs hover:bg-accent'
                    : 'size-11',
            )
        "
        data-test="favorite-button"
        @click="toggle"
    >
        <span
            :class="
                cn(
                    'flex size-9 shrink-0 items-center justify-center rounded-full transition-colors',
                    showLabel
                        ? 'text-muted-foreground'
                        : variant === 'overlay'
                          ? 'bg-white/85 text-neutral-700 shadow-sm backdrop-blur-sm group-hover/fav:bg-white dark:bg-black/45 dark:text-neutral-100 dark:group-hover/fav:bg-black/65'
                          : 'border bg-background text-muted-foreground shadow-xs group-hover/fav:bg-accent',
                )
            "
        >
            <Heart
                :key="popKey"
                :class="
                    cn(
                        'size-5 transition-colors',
                        isFavorite
                            ? 'animate-heart-pop fill-primary text-primary'
                            : 'group-hover/fav:text-primary',
                    )
                "
                aria-hidden="true"
            />
        </span>
        <span v-if="showLabel" class="text-sm font-medium">
            {{ isFavorite ? 'Favorited' : 'Add to favorites' }}
        </span>
    </button>
</template>
