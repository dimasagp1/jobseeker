<script setup>
import { ref, computed, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Briefcase, ClipboardCheck, BellRing, ArrowLeft } from 'lucide-vue-next';
import ThemeSwitcher from '@/Components/ThemeSwitcher.vue';
import FlashToast from '@/Components/FlashToast.vue';

const page = usePage();
const site = computed(() => page.props.siteSettings || {});
const bannerImageUrl = computed(() => site.value.guest_banner_image_url || site.value.hero_image_url || null);

const AUTH_ORDER = {
    'Auth/Login': 0,
    'Auth/Register': 1,
    'Auth/ForgotPassword': 2,
    'Auth/ResetPassword': 3,
    'Auth/ConfirmPassword': 4,
    'Auth/VerifyEmail': 5,
};

const transitionName = ref('auth-slide-left');

watch(
    () => page.component,
    (next, prev) => {
        if (!prev || next === prev) return;
        const nextIdx = AUTH_ORDER[next] ?? 0;
        const prevIdx = AUTH_ORDER[prev] ?? 0;
        transitionName.value = nextIdx >= prevIdx ? 'auth-slide-left' : 'auth-slide-right';
    }
);

const isLoginOrRegister = computed(() => page.component === 'Auth/Login' || page.component === 'Auth/Register');
const isRegister = computed(() => page.component === 'Auth/Register');

const highlights = [
    {
        icon: Briefcase,
        title: 'Satu Profil untuk Semua Lowongan',
        desc: 'Lengkapi CV, pengalaman, dan keahlian sekali untuk melamar berbagai posisi terbuka.',
    },
    {
        icon: ClipboardCheck,
        title: 'Assessment & Psikotes Online Terpadu',
        desc: 'Kerjakan Kraepelin, DISC, MSDT, dan PAPI Kostick langsung dari portal tanpa aplikasi tambahan.',
    },
    {
        icon: BellRing,
        title: 'Progres Seleksi Transparan',
        desc: 'Pantau status berkas, jadwal wawancara, dan hasil seleksi secara real-time.',
    },
];
</script>

<template>
    <div class="grid min-h-screen grid-cols-1 lg:h-screen lg:overflow-hidden lg:grid-cols-12">
        <!-- Left Architectural Editorial Panel with Admin Uploaded Photo (Locked to Viewport, Zero Scroll) -->
        <div
            class="vt-hero-visual relative hidden flex-col justify-between overflow-hidden border-r border-zinc-200 bg-zinc-950 bg-subtle-grid p-8 text-white dark:border-zinc-800 lg:col-span-5 lg:flex lg:h-screen xl:p-12"
            :style="
                bannerImageUrl
                    ? {
                          backgroundImage: `linear-gradient(180deg, rgba(9,9,11,0.58) 0%, rgba(9,9,11,0.74) 48%, rgba(9,9,11,0.92) 100%), url(${bannerImageUrl})`,
                          backgroundSize: 'cover',
                          backgroundPosition: 'center',
                      }
                    : {}
            "
        >
            <!-- Top Brand -->
            <Link href="/" prefetch view-transition class="vt-brand-desktop relative z-10 inline-flex w-fit shrink-0 items-center gap-3">
                <img
                    v-if="site.company_logo_url"
                    :src="site.company_logo_url"
                    alt="Logo"
                    class="h-9 w-9 rounded-md bg-white object-contain p-1 shadow-sm"
                />
                <span v-else class="flex h-9 w-9 items-center justify-center rounded-md bg-brand text-sm font-extrabold text-white">
                    {{ (site.company_name || 'H').charAt(0).toUpperCase() }}
                </span>
                <span class="text-base font-bold tracking-tight text-white drop-shadow-sm">
                    {{ site.company_name || 'HerbaTech' }}
                </span>
            </Link>

            <!-- Center Bold Informative Copy -->
            <div class="relative z-10 my-auto max-w-md space-y-5 py-4">
                <div class="space-y-2.5">
                    <div class="flex items-center gap-2.5">
                        <span class="h-1 w-10 rounded-full bg-brand" />
                        <span class="text-xs font-bold uppercase tracking-widest text-white/90">
                            Portal Karir Resmi
                        </span>
                    </div>

                    <h1 class="text-3xl font-extrabold leading-[1.15] tracking-tight text-white drop-shadow-sm xl:text-4xl">
                        {{ site.guest_banner_title || 'Rekrutmen terstruktur dalam satu ruang kerja.' }}
                    </h1>

                    <p class="text-sm font-semibold leading-relaxed text-zinc-100/95 xl:text-base">
                        {{
                            site.guest_banner_description ||
                            'Kelola lamaran, berkas CV, psikotes online, dan jadwal seleksi secara langsung dalam satu portal terintegrasi.'
                        }}
                    </p>
                </div>

                <!-- Informative Portal Highlights -->
                <div class="space-y-3 rounded-lg border border-white/15 bg-zinc-950/60 p-4 backdrop-blur-sm">
                    <div v-for="(item, idx) in highlights" :key="idx" class="flex items-start gap-3">
                        <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-brand text-white">
                            <component :is="item.icon" class="h-4 w-4" />
                        </div>
                        <div>
                            <p class="text-sm font-bold leading-snug text-white">{{ item.title }}</p>
                            <p class="mt-0.5 text-xs font-medium leading-relaxed text-zinc-200/90">{{ item.desc }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="relative z-10 flex shrink-0 items-center justify-between border-t border-white/15 pt-4 text-xs font-medium text-zinc-300">
                <span>&copy; {{ new Date().getFullYear() }} {{ site.company_name || 'HerbaTech' }}</span>
                <Link href="/jobs" prefetch view-transition class="font-bold text-white underline-offset-4 hover:underline">Lihat Lowongan &rarr;</Link>
            </div>
        </div>

        <!-- Right Clean Form Column (Fixed Header + Independently Scrollable Form Body) -->
        <div class="flex min-h-screen flex-col bg-white dark:bg-zinc-950 lg:col-span-7 lg:h-screen lg:min-h-0 lg:overflow-hidden">
            <header class="sticky top-0 z-20 flex shrink-0 items-center justify-between gap-3 border-b border-zinc-200/70 bg-white/95 px-5 py-4 backdrop-blur-sm dark:border-zinc-800/70 dark:bg-zinc-950/95 sm:px-10">
                <Link href="/" prefetch view-transition class="vt-brand-mobile flex items-center gap-2.5 lg:hidden">
                    <img
                        v-if="site.company_logo_url"
                        :src="site.company_logo_url"
                        alt="Logo"
                        class="h-8 w-8 shrink-0 rounded-md bg-white object-contain p-0.5 ring-1 ring-zinc-200 dark:ring-zinc-800"
                    />
                    <span v-else class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-brand text-xs font-bold text-white">
                        {{ (site.company_name || 'H').charAt(0).toUpperCase() }}
                    </span>
                    <span class="truncate text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ site.company_name || 'HerbaTech' }}</span>
                </Link>

                <Link
                    href="/"
                    prefetch
                    view-transition
                    class="hidden items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-900 dark:hover:text-zinc-100 lg:inline-flex"
                >
                    <ArrowLeft class="h-3.5 w-3.5" />
                    <span>Kembali ke Beranda</span>
                </Link>

                <div class="vt-theme-switcher ml-auto">
                    <ThemeSwitcher />
                </div>
            </header>

            <div class="scrollbar-subtle flex flex-1 overflow-y-auto px-5 py-6 sm:px-10">
                <div class="mx-auto my-auto w-full max-w-sm py-4">
                    <!-- Seamless Segmented Switcher for Login / Register -->
                    <div
                        v-if="isLoginOrRegister"
                        class="relative mb-7 grid grid-cols-2 rounded-lg border border-zinc-200/80 bg-zinc-100/90 p-1 dark:border-zinc-800 dark:bg-zinc-900"
                    >
                        <span
                            aria-hidden="true"
                            class="pointer-events-none absolute inset-y-1 left-1 w-[calc(50%-0.25rem)] rounded-md bg-white shadow-sm ring-1 ring-zinc-200/70 transition-transform duration-200 ease-out dark:bg-zinc-800 dark:ring-zinc-700/70"
                            :class="isRegister ? 'translate-x-full' : 'translate-x-0'"
                        />
                        <Link
                            href="/login"
                            prefetch
                            class="relative z-10 py-1.5 text-center text-xs font-semibold transition-colors duration-200"
                            :class="!isRegister ? 'text-zinc-950 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-zinc-200'"
                        >
                            Masuk Akun
                        </Link>
                        <Link
                            href="/register"
                            prefetch
                            class="relative z-10 py-1.5 text-center text-xs font-semibold transition-colors duration-200"
                            :class="isRegister ? 'text-zinc-950 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-zinc-200'"
                        >
                            Daftar Akun
                        </Link>
                    </div>

                    <!-- Directional Form Transition -->
                    <div class="overflow-x-clip">
                        <Transition :name="transitionName" mode="out-in">
                            <div :key="page.component">
                                <slot />
                            </div>
                        </Transition>
                    </div>
                </div>
            </div>
        </div>

        <FlashToast />
    </div>
</template>
