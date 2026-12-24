<script setup>
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Menu, X, LogOut } from 'lucide-vue-next';
import ThemeSwitcher from '@/Components/ThemeSwitcher.vue';
import FlashToast from '@/Components/FlashToast.vue';

const page = usePage();
const mobileMenuOpen = ref(false);

const site = computed(() => page.props.siteSettings || {});
const user = computed(() => page.props.auth?.user || null);
const currentUrl = computed(() => page.url);

function logout() {
    mobileMenuOpen.value = false;
    router.post('/logout');
}
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <!-- Crisp 56px Top Navigation -->
        <header class="sticky top-0 z-30 border-b border-zinc-200 bg-white/95 backdrop-blur-sm dark:border-zinc-800 dark:bg-zinc-950/95">
            <div class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <div class="flex items-center gap-7">
                    <Link href="/" prefetch class="vt-brand-public flex items-center gap-2.5">
                        <img
                            v-if="site.company_logo_url"
                            :src="site.company_logo_url"
                            alt="Logo"
                            class="h-7 w-7 rounded object-contain"
                        />
                        <span v-else class="flex h-7 w-7 items-center justify-center rounded-md bg-brand text-xs font-bold text-white">
                            {{ (site.company_name || 'H').charAt(0).toUpperCase() }}
                        </span>
                        <span class="text-sm font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">
                            {{ site.company_name || 'HerbaTech' }}
                        </span>
                    </Link>

                    <nav class="hidden items-center gap-5 text-[13px] font-medium md:flex">
                        <Link
                            href="/"
                            prefetch
                            class="transition"
                            :class="currentUrl === '/' ? 'text-zinc-950 dark:text-white' : 'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100'"
                        >
                            Beranda
                        </Link>
                        <Link
                            href="/jobs"
                            prefetch
                            class="transition"
                            :class="currentUrl.startsWith('/job') ? 'text-zinc-950 dark:text-white' : 'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100'"
                        >
                            Lowongan
                        </Link>
                    </nav>
                </div>

                <div class="flex items-center gap-2">
                    <div class="vt-theme-switcher">
                        <ThemeSwitcher />
                    </div>

                    <span class="mx-1 hidden h-4 w-px bg-zinc-200 dark:bg-zinc-800 sm:inline-block" />

                    <template v-if="user">
                        <Link
                            href="/dashboard"
                            prefetch
                            view-transition
                            class="hidden h-8 items-center rounded-md bg-brand px-3.5 text-xs font-medium text-white transition hover:bg-brand-hover sm:inline-flex"
                        >
                            Dashboard
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            href="/login"
                            prefetch
                            view-transition
                            class="hidden h-8 items-center rounded-md px-3 text-xs font-medium text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-900 sm:inline-flex"
                        >
                            Masuk
                        </Link>
                        <Link
                            href="/register"
                            prefetch
                            view-transition
                            class="hidden h-8 items-center rounded-md bg-brand px-3.5 text-xs font-medium text-white transition hover:bg-brand-hover sm:inline-flex"
                        >
                            Daftar
                        </Link>
                    </template>

                    <button
                        type="button"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-zinc-200 text-zinc-600 dark:border-zinc-800 dark:text-zinc-300 md:hidden"
                    >
                        <X v-if="mobileMenuOpen" class="h-4 w-4" />
                        <Menu v-else class="h-4 w-4" />
                    </button>
                </div>
            </div>

            <div
                v-if="mobileMenuOpen"
                class="border-t border-zinc-200 bg-white px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950 md:hidden"
            >
                <div class="flex flex-col gap-1 text-sm">
                    <Link href="/" @click="mobileMenuOpen = false" class="rounded-md px-2.5 py-2 font-medium text-zinc-800 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-900">Beranda</Link>
                    <Link href="/jobs" @click="mobileMenuOpen = false" class="rounded-md px-2.5 py-2 font-medium text-zinc-800 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-900">Lowongan</Link>
                    <div class="mt-2 flex gap-2 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                        <template v-if="user">
                            <Link href="/dashboard" prefetch view-transition @click="mobileMenuOpen = false" class="flex-1 rounded-md bg-brand py-2 text-center text-xs font-medium text-white">Dashboard</Link>
                            <button type="button" @click="logout" class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-md border border-zinc-200 py-2 text-center text-xs font-medium text-zinc-700 hover:border-rose-300 hover:text-rose-600 dark:border-zinc-800 dark:text-zinc-200">
                                <LogOut class="h-3.5 w-3.5" />
                                <span>Keluar</span>
                            </button>
                        </template>
                        <template v-else>
                            <Link href="/login" prefetch view-transition @click="mobileMenuOpen = false" class="flex-1 rounded-md border border-zinc-200 py-2 text-center text-xs font-medium dark:border-zinc-800">Masuk</Link>
                            <Link href="/register" prefetch view-transition @click="mobileMenuOpen = false" class="flex-1 rounded-md bg-brand py-2 text-center text-xs font-medium text-white">Daftar</Link>
                        </template>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <Transition name="public-fade" mode="out-in">
                <div :key="page.component">
                    <slot />
                </div>
            </Transition>
        </main>

        <footer class="border-t border-zinc-200 bg-white py-6 dark:border-zinc-800 dark:bg-zinc-950">
            <div class="mx-auto flex max-w-6xl flex-col justify-between gap-3 px-4 text-xs text-zinc-500 dark:text-zinc-400 sm:flex-row sm:items-center sm:px-6">
                <div class="flex items-center gap-2">
                    <span class="font-semibold text-zinc-800 dark:text-zinc-200">{{ site.company_name || 'HerbaTech' }}</span>
                    <span>·</span>
                    <span>Portal Karir Resmi</span>
                </div>
                <p>&copy; {{ new Date().getFullYear() }} {{ site.company_name || 'HerbaTech' }}</p>
            </div>
        </footer>

        <FlashToast />
    </div>
</template>
