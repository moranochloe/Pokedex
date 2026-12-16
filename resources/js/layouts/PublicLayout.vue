<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { FolderHeart, Heart, LayoutGrid, Menu, Moon, Sun } from '@lucide/vue';
import { computed } from 'vue';
import ApiStatusBanner from '@/components/pokedex/ApiStatusBanner.vue';
import PokeballLogo from '@/components/pokedex/PokeballLogo.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { Toaster } from '@/components/ui/sonner';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useAppearance } from '@/composables/useAppearance';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useInitials } from '@/composables/useInitials';
import { cn } from '@/lib/utils';
import { home, login, register } from '@/routes';
import { index as collectionsIndex } from '@/routes/collections';
import { index as favoritesIndex } from '@/routes/favorites';
import { index as pokedexIndex } from '@/routes/pokedex';
import type { NavItem, User } from '@/types';

const page = usePage();
// Guests have no user even though the shared type says there always is one.
const user = computed(() => page.props.auth.user as User | null);
const stale = computed(() => page.props.apiStatus.stale);

const { isCurrentOrParentUrl } = useCurrentUrl();
const { getInitials } = useInitials();
const { resolvedAppearance, updateAppearance } = useAppearance();

const navItems: NavItem[] = [
    { title: 'Pokédex', href: pokedexIndex(), icon: LayoutGrid },
    { title: 'Favorites', href: favoritesIndex(), icon: Heart },
    { title: 'Collections', href: collectionsIndex(), icon: FolderHeart },
];

function toggleTheme() {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
}

const year = new Date().getFullYear();
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background">
        <a
            href="#main"
            class="sr-only z-[60] rounded-md bg-primary px-3 py-2 text-primary-foreground focus:not-sr-only focus:fixed focus:top-2 focus:left-2"
        >
            Skip to content
        </a>

        <header
            class="sticky top-0 z-40 border-b bg-background/85 backdrop-blur supports-[backdrop-filter]:bg-background/70"
        >
            <div
                class="mx-auto flex h-16 max-w-7xl items-center gap-2 px-4 sm:px-6"
            >
                <!-- Mobile menu -->
                <Sheet>
                    <SheetTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="-ml-2 size-11 md:hidden"
                            aria-label="Open menu"
                        >
                            <Menu class="size-5" />
                        </Button>
                    </SheetTrigger>
                    <SheetContent side="left" class="w-[300px] p-0">
                        <SheetHeader class="border-b p-5 text-left">
                            <SheetTitle class="flex items-center gap-2">
                                <PokeballLogo
                                    class="size-7"
                                    aria-hidden="true"
                                />
                                Pokédex
                            </SheetTitle>
                            <SheetDescription class="sr-only">
                                Site navigation
                            </SheetDescription>
                        </SheetHeader>
                        <nav
                            class="flex flex-col gap-1 p-3"
                            aria-label="Mobile"
                        >
                            <SheetClose
                                v-for="item in navItems"
                                :key="item.title"
                                as-child
                            >
                                <Link
                                    :href="item.href"
                                    :class="
                                        cn(
                                            'flex min-h-11 items-center gap-3 rounded-lg px-3 text-base font-medium transition-colors hover:bg-accent',
                                            isCurrentOrParentUrl(item.href) &&
                                                'bg-primary/10 text-primary',
                                        )
                                    "
                                >
                                    <component
                                        :is="item.icon"
                                        class="size-5"
                                        aria-hidden="true"
                                    />
                                    {{ item.title }}
                                </Link>
                            </SheetClose>
                        </nav>
                        <div v-if="!user" class="mt-2 flex flex-col gap-2 p-3">
                            <SheetClose as-child>
                                <Button as-child size="lg" class="min-h-11">
                                    <Link :href="register()"
                                        >Create account</Link
                                    >
                                </Button>
                            </SheetClose>
                            <SheetClose as-child>
                                <Button
                                    as-child
                                    variant="outline"
                                    size="lg"
                                    class="min-h-11"
                                >
                                    <Link :href="login()">Log in</Link>
                                </Button>
                            </SheetClose>
                        </div>
                    </SheetContent>
                </Sheet>

                <Link
                    :href="home()"
                    class="group flex min-h-11 items-center gap-2 rounded-md py-1 pr-2 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    <PokeballLogo
                        class="size-8 transition-transform group-hover:rotate-[20deg] motion-reduce:transition-none"
                        aria-hidden="true"
                    />
                    <span class="text-lg font-extrabold tracking-tight">
                        Poké<span class="text-primary">dex</span>
                    </span>
                </Link>

                <!-- Desktop nav -->
                <nav
                    class="ml-6 hidden items-center gap-1 md:flex"
                    aria-label="Main"
                >
                    <Link
                        v-for="item in navItems"
                        :key="item.title"
                        :href="item.href"
                        :aria-current="
                            isCurrentOrParentUrl(item.href) ? 'page' : undefined
                        "
                        :class="
                            cn(
                                'relative flex h-11 items-center gap-2 rounded-lg px-3 text-sm font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                                isCurrentOrParentUrl(item.href) &&
                                    'text-foreground after:absolute after:inset-x-3 after:-bottom-[9px] after:h-0.5 after:rounded-full after:bg-primary',
                            )
                        "
                    >
                        <component
                            :is="item.icon"
                            class="size-4"
                            aria-hidden="true"
                        />
                        {{ item.title }}
                    </Link>
                </nav>

                <div class="ml-auto flex items-center gap-1 sm:gap-2">
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-11"
                        :aria-label="
                            resolvedAppearance === 'dark'
                                ? 'Switch to light mode'
                                : 'Switch to dark mode'
                        "
                        data-test="theme-toggle"
                        @click="toggleTheme"
                    >
                        <Sun
                            v-if="resolvedAppearance === 'dark'"
                            class="size-5"
                        />
                        <Moon v-else class="size-5" />
                    </Button>

                    <template v-if="user">
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button
                                    variant="ghost"
                                    class="size-11 rounded-full p-0"
                                    aria-label="Account menu"
                                >
                                    <Avatar
                                        class="size-9 overflow-hidden rounded-full"
                                    >
                                        <AvatarImage
                                            v-if="user.avatar"
                                            :src="user.avatar"
                                            :alt="user.name"
                                        />
                                        <AvatarFallback
                                            class="bg-primary/10 font-semibold text-primary"
                                        >
                                            {{ getInitials(user.name) }}
                                        </AvatarFallback>
                                    </Avatar>
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" class="w-56">
                                <UserMenuContent :user="user" />
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </template>
                    <template v-else>
                        <Button
                            as-child
                            variant="ghost"
                            class="hidden min-h-11 sm:inline-flex"
                        >
                            <Link :href="login()">Log in</Link>
                        </Button>
                        <Button as-child class="min-h-11">
                            <Link :href="register()">Sign up</Link>
                        </Button>
                    </template>
                </div>
            </div>
        </header>

        <ApiStatusBanner v-if="stale" />

        <main id="main" class="flex-1">
            <slot />
        </main>

        <footer class="border-t bg-muted/30">
            <div
                class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-8 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
                <div class="flex shrink-0 items-center gap-2 whitespace-nowrap">
                    <PokeballLogo class="size-6" aria-hidden="true" />
                    <span class="font-semibold text-foreground">Pokédex</span>
                    <span>&copy; {{ year }}</span>
                </div>
                <p class="max-w-xl text-pretty">
                    Data and artwork come from
                    <a
                        href="https://pokeapi.co"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-medium text-foreground underline underline-offset-4 hover:text-primary"
                        >PokéAPI</a
                    >. Pokémon and Pokémon character names are trademarks of
                    Nintendo; this is an unofficial fan project.
                </p>
            </div>
        </footer>

        <Toaster />
    </div>
</template>
