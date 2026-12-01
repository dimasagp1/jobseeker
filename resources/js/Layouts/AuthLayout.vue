<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Briefcase, ClipboardCheck, BellRing } from 'lucide-vue-next';
import ThemeSwitcher from '@/Components/ThemeSwitcher.vue';
import FlashToast from '@/Components/FlashToast.vue';

const page = usePage();
const site = computed(() => page.props.siteSettings || {});
const bannerImageUrl = computed(() => site.value.guest_banner_image_url || site.value.hero_image_url || null);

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
    <div class="grid min-h-screen grid-cols-1 lg:grid-cols-12">
        <!-- Left Architectural Editorial Panel with Admin Uploaded Photo -->
        <div
            class="relative hidden flex-col justify-between overflow-hidden border-r border-zinc-200 bg-zinc-950 bg-subtle-grid p-10 text-white dark:border-zinc-800 lg:col-span-5 lg:flex xl:p-12"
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
            <Link href="/" class="relative z-10 flex items-center gap-3">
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
            <div class="relative z-10 my-auto max-w-md space-y-6 py-8">
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5">
                        <span class="h-1 w-10 rounded-full bg-brand" />
                        <span class="text-xs font-bold uppercase tracking-widest text-white/90">
                            Portal Karir Resmi
                        </span>
                    </div>

                    <h1 class="text-3xl font-extrabold leading-[1.15] tracking-tight text-white drop-shadow-sm xl:text-4xl">
                        {{ site.guest_banner_title || 'Rekrutmen terstruktur dalam satu ruang kerja.' }}
                    </h1>

                    <p class="text-base font-semibold leading-relaxed text-zinc-100/95">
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
            <div class="relative z-10 flex items-center justify-between border-t border-white/15 pt-4 text-xs font-medium text-zinc-300">
                <span>&copy; {{ new Date().getFullYear() }} {{ site.company_name || 'HerbaTech' }}</span>
                <Link href="/jobs" class="font-bold text-white underline-offset-4 hover:underline">Lihat Lowongan &rarr;</Link>
            </div>
        </div>

        <!-- Right Clean Form Column -->
        <div class="flex flex-col bg-white px-5 py-6 dark:bg-zinc-950 sm:px-10 lg:col-span-7">
            <div class="flex items-center justify-between">
                <Link href="/" class="flex items-center gap-2.5 lg:hidden">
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
                <div class="ml-auto">
                    <ThemeSwitcher />
                </div>
            </div>

            <div class="mx-auto my-auto w-full max-w-sm py-10">
                <slot />
            </div>
        </div>

        <FlashToast />
    </div>
</template>
