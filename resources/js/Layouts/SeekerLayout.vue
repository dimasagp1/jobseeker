<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Briefcase, ClipboardCheck, Home, FileText, Bookmark, User, LogOut } from 'lucide-vue-next';
import ThemeSwitcher from '@/Components/ThemeSwitcher.vue';
import FlashToast from '@/Components/FlashToast.vue';
import UserAvatar from '@/Components/UserAvatar.vue';

const page = usePage();
const site = computed(() => page.props.siteSettings || {});
const user = computed(() => page.props.auth?.user || {});
const currentUrl = computed(() => page.url);
const isInternalEmployee = computed(() => Boolean(user.value?.is_internal_employee));
const hasAssessmentMenu = computed(() => Boolean(user.value?.has_assessment_menu));
const activeAssessmentsCount = computed(() => Number(user.value?.active_assessments_count || 0));

const isItemActive = (item) => {
    if (Array.isArray(item.prefixes)) {
        return item.prefixes.some((prefix) => currentUrl.value.startsWith(prefix));
    }
    return currentUrl.value.startsWith(item.match);
};

const navItems = computed(() => {
    if (isInternalEmployee.value) {
        return [
            { href: '/seeker/dashboard', label: 'Beranda', icon: Home, match: '/seeker/dashboard' },
            {
                href: '/seeker/assessments',
                label: 'Psikotes',
                icon: ClipboardCheck,
                match: '/seeker/assessments',
                prefixes: [
                    '/seeker/assessments',
                    '/seeker/kraepelin-test',
                    '/seeker/disc-test',
                    '/seeker/msdt-test',
                    '/seeker/papi-test',
                ],
                badge: activeAssessmentsCount.value > 0 ? activeAssessmentsCount.value : null,
            },
            { href: '/seeker/profile', label: 'Profil', icon: User, match: '/seeker/profile' },
        ];
    }

    const items = [
        { href: '/seeker/dashboard', label: 'Beranda', icon: Home, match: '/seeker/dashboard' },
        { href: '/seeker/jobs', label: 'Lowongan', icon: Briefcase, match: '/seeker/jobs' },
        { href: '/seeker/applications', label: 'Lamaran', icon: FileText, match: '/seeker/applications' },
    ];

    if (hasAssessmentMenu.value) {
        items.push({
            href: '/seeker/assessments',
            label: 'Psikotes',
            icon: ClipboardCheck,
            match: '/seeker/assessments',
            prefixes: [
                '/seeker/assessments',
                '/seeker/kraepelin-test',
                '/seeker/disc-test',
                '/seeker/msdt-test',
                '/seeker/papi-test',
            ],
            badge: activeAssessmentsCount.value > 0 ? activeAssessmentsCount.value : null,
        });
    }

    items.push(
        { href: '/seeker/saved-jobs', label: 'Tersimpan', icon: Bookmark, match: '/seeker/saved-jobs' },
        { href: '/seeker/profile', label: 'Profil', icon: User, match: '/seeker/profile' }
    );

    return items;
});

const mobileGridClass = computed(() => {
    const count = navItems.value.length;
    if (count === 3) return 'grid-cols-3';
    if (count === 4) return 'grid-cols-4';
    if (count >= 6) return 'grid-cols-6';
    return 'grid-cols-5';
});

function logout() {
    router.post('/logout');
}
</script>

<template>
    <div class="flex min-h-screen flex-col pb-16 md:pb-0">
        <header class="sticky top-0 z-30 border-b border-zinc-200 bg-white/95 backdrop-blur-sm dark:border-zinc-800 dark:bg-zinc-950/95">
            <div class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-2 px-4 sm:gap-4 sm:px-6">
                <div class="flex min-w-0 flex-1 items-center gap-4 md:gap-6">
                    <Link href="/seeker/dashboard" class="flex min-w-0 items-center gap-2.5">
                        <img
                            v-if="site.company_logo_url"
                            :src="site.company_logo_url"
                            alt="Logo"
                            class="h-7 w-7 shrink-0 rounded object-contain"
                        />
                        <span v-else class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-brand text-xs font-bold text-white">
                            {{ (site.company_name || 'H').charAt(0).toUpperCase() }}
                        </span>
                        <span class="truncate text-sm font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">
                            {{ site.company_name || 'HerbaTech' }}
                        </span>
                    </Link>

                    <nav class="hidden shrink-0 items-center gap-1 md:flex">
                        <Link
                            v-for="item in navItems"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-[13px] font-medium transition"
                            :class="
                                isItemActive(item)
                                    ? 'bg-zinc-100 text-zinc-950 dark:bg-zinc-800 dark:text-white'
                                    : 'text-zinc-500 hover:bg-zinc-100/70 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-900 dark:hover:text-zinc-100'
                            "
                        >
                            <component :is="item.icon" class="h-3.5 w-3.5" :class="isItemActive(item) ? 'text-brand-fg' : ''" />
                            <span>{{ item.label }}</span>
                            <span
                                v-if="item.badge"
                                class="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-brand px-1 text-[10px] font-bold text-white"
                            >
                                {{ item.badge }}
                            </span>
                        </Link>
                    </nav>
                </div>

                <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                    <ThemeSwitcher />
                    <Link
                        href="/seeker/profile"
                        class="hidden h-8 items-center gap-2 rounded-md border border-zinc-200 bg-white px-2.5 text-xs font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 sm:inline-flex"
                    >
                        <UserAvatar :src="user.avatar_url" :name="user.name" size="xs" />
                        <span class="max-w-[110px] truncate">{{ user.name }}</span>
                    </Link>
                    <button
                        type="button"
                        @click="logout"
                        class="inline-flex h-8 items-center justify-center gap-1.5 rounded-md border border-zinc-200 px-2.5 text-xs font-medium text-zinc-600 transition hover:border-rose-300 hover:text-rose-600 dark:border-zinc-800 dark:text-zinc-300 dark:hover:text-rose-400"
                        title="Keluar"
                    >
                        <LogOut class="h-3.5 w-3.5 shrink-0" />
                        <span>Keluar</span>
                    </button>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6">
            <slot />
        </main>

        <!-- Mobile Bottom Navigation -->
        <nav
            class="fixed inset-x-0 bottom-0 z-30 grid border-t border-zinc-200 bg-white px-1 py-1.5 dark:border-zinc-800 dark:bg-zinc-950 md:hidden"
            :class="mobileGridClass"
        >
            <Link
                v-for="item in navItems"
                :key="item.href"
                :href="item.href"
                class="flex flex-col items-center justify-center gap-0.5 py-1 text-[11px] font-medium"
                :class="isItemActive(item) ? 'text-brand-fg' : 'text-zinc-500 dark:text-zinc-400'"
            >
                <component :is="item.icon" class="h-4 w-4" />
                <span>{{ item.label }}</span>
            </Link>
        </nav>

        <FlashToast />
    </div>
</template>
