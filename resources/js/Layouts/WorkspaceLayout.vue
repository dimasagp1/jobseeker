<script setup>
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    LayoutDashboard,
    Briefcase,
    FileSignature,
    ClipboardCheck,
    Users,
    Building2,
    Mail,
    Tags,
    MapPin,
    BookUser,
    PieChart,
    TrendingUp,
    UserCheck,
    Menu,
    X,
    LogOut,
    PanelLeftClose,
    PanelLeftOpen,
} from 'lucide-vue-next';
import ThemeSwitcher from '@/Components/ThemeSwitcher.vue';
import FlashToast from '@/Components/FlashToast.vue';
import UserAvatar from '@/Components/UserAvatar.vue';

defineProps({
    title: { type: String, default: 'Dashboard' },
});

const page = usePage();
const site = computed(() => page.props.siteSettings || {});
const user = computed(() => page.props.auth?.user || {});
const isSuperAdmin = computed(() => Boolean(user.value?.is_superadmin));
const currentUrl = computed(() => page.url);

const collapsed = ref(false);
const mobileOpen = ref(false);

const menuGroups = computed(() => [
    {
        label: 'Ringkasan',
        items: [
            { href: '/admin/dashboard', label: 'Dashboard', icon: LayoutDashboard, match: '/admin/dashboard' },
        ],
    },
    {
        label: 'Rekrutmen',
        items: [
            { href: '/admin/jobs', label: 'Daftar Lowongan', icon: Briefcase, match: '/admin/jobs' },
            { href: '/admin/applications', label: 'Data Lamaran', icon: FileSignature, match: '/admin/applications' },
            { href: '/admin/assessments', label: 'Psikotes Karyawan', icon: ClipboardCheck, match: '/admin/assessments' },
        ],
    },
    {
        label: isSuperAdmin.value ? 'Data Master & Sistem' : 'Data Master',
        items: [
            ...(isSuperAdmin.value
                ? [
                      { href: '/admin/users', label: 'Pengguna', icon: Users, match: '/admin/users' },
                      { href: '/admin/settings', label: 'Identitas & Tema', icon: Building2, match: '/admin/settings' },
                      { href: '/admin/email-settings', label: 'Pengaturan Email', icon: Mail, match: '/admin/email-settings' },
                      { href: '/admin/categories', label: 'Kategori Pekerjaan', icon: Tags, match: '/admin/categories' },
                  ]
                : []),
            { href: '/admin/locations', label: 'Lokasi Penempatan', icon: MapPin, match: '/admin/locations' },
            { href: '/admin/reference-types', label: 'Jenis Referensi', icon: BookUser, match: '/admin/reference-types' },
        ],
    },
    {
        label: 'Laporan',
        items: [
            { href: '/admin/reports/jobs', label: 'Laporan Lowongan', icon: PieChart, match: '/admin/reports/jobs' },
            { href: '/admin/reports/applications', label: 'Tren Lamaran', icon: TrendingUp, match: '/admin/reports/applications' },
            ...(isSuperAdmin.value
                ? [{ href: '/admin/reports/users', label: 'Laporan Pengguna', icon: UserCheck, match: '/admin/reports/users' }]
                : []),
        ],
    },
]);

function logout() {
    router.post('/logout');
}
</script>

<template>
    <div class="flex min-h-screen">
        <!-- Mobile Backdrop -->
        <div
            v-if="mobileOpen"
            @click="mobileOpen = false"
            class="fixed inset-0 z-40 bg-black/40 lg:hidden"
        />

        <!-- Linear/Stripe-inspired Clean Sidebar (Locked to viewport height on desktop) -->
        <aside
            class="fixed inset-y-0 left-0 z-50 flex h-[100dvh] flex-col border-r border-zinc-200 bg-white transition-all duration-150 print:hidden dark:border-zinc-800 dark:bg-zinc-950 lg:sticky lg:top-0 lg:h-screen lg:shrink-0"
            :class="[
                mobileOpen ? 'translate-x-0 w-60' : '-translate-x-full lg:translate-x-0',
                collapsed ? 'lg:w-16' : 'lg:w-60',
            ]"
        >
            <div class="flex h-14 items-center justify-between gap-2 border-b border-zinc-200 px-3.5 dark:border-zinc-800">
                <Link href="/admin/dashboard" class="flex min-w-0 items-center gap-2.5">
                    <img
                        v-if="site.company_logo_url"
                        :src="site.company_logo_url"
                        alt="Logo"
                        class="h-7 w-7 shrink-0 rounded object-contain"
                    />
                    <span v-else class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-brand text-xs font-bold text-white">
                        {{ (site.company_name || 'H').charAt(0).toUpperCase() }}
                    </span>
                    <div v-if="!collapsed" class="min-w-0">
                        <p class="truncate text-xs font-semibold text-zinc-900 dark:text-zinc-100">{{ site.company_name || 'HerbaTech' }}</p>
                        <p class="truncate text-[11px] font-medium text-zinc-500">
                            {{ isSuperAdmin ? 'Superadmin' : 'Admin HR' }}
                        </p>
                    </div>
                </Link>
                <button type="button" @click="mobileOpen = false" class="p-1 text-zinc-500 lg:hidden">
                    <X class="h-4 w-4" />
                </button>
            </div>

            <div class="scrollbar-subtle flex-1 space-y-5 overflow-y-auto px-2.5 py-4">
                <div v-for="group in menuGroups" :key="group.label" class="space-y-0.5">
                    <p
                        v-if="!collapsed"
                        class="px-2 pb-1 text-[11px] font-medium text-zinc-400 dark:text-zinc-500"
                    >
                        {{ group.label }}
                    </p>
                    <Link
                        v-for="item in group.items"
                        :key="item.href"
                        :href="item.href"
                        @click="mobileOpen = false"
                        :title="item.label"
                        class="flex items-center gap-2.5 rounded-md px-2.5 py-1.5 text-[13px] font-medium transition"
                        :class="
                            currentUrl.startsWith(item.match)
                                ? 'bg-zinc-100 text-zinc-950 dark:bg-zinc-800/90 dark:text-white'
                                : 'text-zinc-600 hover:bg-zinc-100/70 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-900 dark:hover:text-zinc-100'
                        "
                    >
                        <component
                            :is="item.icon"
                            class="h-4 w-4 shrink-0"
                            :class="currentUrl.startsWith(item.match) ? 'text-brand-fg' : 'text-zinc-400 dark:text-zinc-500'"
                        />
                        <span v-if="!collapsed" class="truncate">{{ item.label }}</span>
                    </Link>
                </div>
            </div>

            <div class="border-t border-zinc-200 p-2.5 dark:border-zinc-800">
                <button
                    type="button"
                    @click="logout"
                    class="flex w-full items-center gap-2.5 rounded-md px-2.5 py-1.5 text-[13px] font-medium text-zinc-500 transition hover:bg-zinc-100 hover:text-rose-600 dark:text-zinc-400 dark:hover:bg-zinc-900 dark:hover:text-rose-400"
                >
                    <LogOut class="h-4 w-4 shrink-0" />
                    <span v-if="!collapsed">Keluar</span>
                </button>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-14 items-center justify-between gap-3 border-b border-zinc-200 bg-white/95 px-4 backdrop-blur-sm print:hidden dark:border-zinc-800 dark:bg-zinc-950/95 sm:px-6">
                <div class="flex min-w-0 items-center gap-2.5">
                    <button
                        type="button"
                        @click="mobileOpen = true"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-zinc-200 text-zinc-600 dark:border-zinc-800 dark:text-zinc-300 lg:hidden"
                    >
                        <Menu class="h-4 w-4" />
                    </button>
                    <button
                        type="button"
                        @click="collapsed = !collapsed"
                        class="hidden h-8 w-8 items-center justify-center rounded-md border border-zinc-200 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:border-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-900 lg:inline-flex"
                    >
                        <PanelLeftOpen v-if="collapsed" class="h-4 w-4" />
                        <PanelLeftClose v-else class="h-4 w-4" />
                    </button>
                    <h1 class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ title }}</h1>
                </div>

                <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                    <ThemeSwitcher />
                    <Link
                        href="/profile"
                        class="flex h-8 items-center gap-2 rounded-md border border-zinc-200 bg-white px-2 text-xs font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 sm:px-2.5"
                    >
                        <UserAvatar :src="user.avatar_url" :name="user.name" size="xs" />
                        <span class="hidden max-w-[120px] truncate sm:inline">{{ user.name }}</span>
                    </Link>
                    <button
                        type="button"
                        @click="logout"
                        class="inline-flex h-8 items-center justify-center gap-1.5 rounded-md border border-zinc-200 px-2.5 text-xs font-medium text-zinc-600 transition hover:border-rose-300 hover:text-rose-600 dark:border-zinc-800 dark:text-zinc-300 dark:hover:text-rose-400 lg:hidden"
                        title="Keluar"
                    >
                        <LogOut class="h-3.5 w-3.5 shrink-0" />
                        <span>Keluar</span>
                    </button>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6">
                <slot />
            </main>
        </div>

        <FlashToast />
    </div>
</template>
