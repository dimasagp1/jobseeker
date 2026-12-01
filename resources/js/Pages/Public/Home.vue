<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Search, ArrowUpRight, ArrowRight, MapPin } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

const props = defineProps({
    jobs: { type: Object, required: true },
    stats: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
});

const page = usePage();
const site = computed(() => page.props.siteSettings || {});
const keyword = ref('');

function searchJobs() {
    router.get('/jobs', keyword.value ? { keyword: keyword.value } : {}, { preserveScroll: false });
}
</script>

<template>
    <Head title="Karir" />
    <div>
        <!-- Editorial Header -->
        <section class="border-b border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
            <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16">
                <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12">
                    <div class="space-y-5 lg:col-span-7">
                        <p class="text-xs font-bold uppercase tracking-widest text-brand-fg">
                            Karir di {{ site.company_name || 'HerbaTech' }}
                        </p>

                        <h1 class="text-3xl font-bold leading-[1.15] tracking-tight text-zinc-950 dark:text-white sm:text-4xl">
                            {{ site.hero_title ? site.hero_title.replace(/\*\*/g, '') : 'Temukan peran yang tepat untuk langkah karir Anda berikutnya.' }}
                        </h1>

                        <p class="max-w-xl text-sm font-bold leading-relaxed text-zinc-700 dark:text-zinc-300">
                            {{
                                site.hero_description ||
                                `Jelajahi posisi yang sedang dibuka di ${site.company_name || 'HerbaTech'}. Kirim lamaran langsung dan pantau setiap tahap seleksi dari satu tempat.`
                            }}
                        </p>

                        <!-- Clean Inline Search -->
                        <form @submit.prevent="searchJobs" class="flex max-w-lg flex-col gap-2 pt-1 sm:flex-row">
                            <div class="relative flex-1">
                                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                                <input
                                    v-model="keyword"
                                    type="text"
                                    placeholder="Cari posisi atau bidang kerja..."
                                    class="h-10 w-full rounded-md border border-zinc-300 bg-white pl-9 pr-3 text-sm text-zinc-900 placeholder-zinc-400 focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                            </div>
                            <button
                                type="submit"
                                class="inline-flex h-10 items-center justify-center rounded-md bg-brand px-5 text-sm font-medium text-white transition hover:bg-brand-hover"
                            >
                                Cari
                            </button>
                        </form>
                    </div>

                    <!-- Right Hero Media -->
                    <div v-if="site.hero_image_url" class="lg:col-span-5">
                        <div class="vt-hero-visual overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-800">
                            <img :src="site.hero_image_url" alt="Tim Kami" class="h-64 w-full object-cover sm:h-80" />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Category Quick Links -->
        <section v-if="categories.length" class="border-b border-zinc-200 bg-zinc-50/70 dark:border-zinc-800 dark:bg-zinc-900/40">
            <div class="mx-auto flex max-w-6xl items-center gap-2 overflow-x-auto px-4 py-3 sm:px-6">
                <span class="shrink-0 text-xs font-medium text-zinc-500">Bidang:</span>
                <Link
                    v-for="cat in categories"
                    :key="cat.id"
                    :href="`/jobs?category=${cat.id}`"
                    class="shrink-0 rounded-md border border-zinc-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 transition hover:border-zinc-400 hover:text-zinc-950 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:border-zinc-600"
                >
                    {{ cat.name }}
                    <span v-if="cat.jobs_count" class="ml-1 text-zinc-400">{{ cat.jobs_count }}</span>
                </Link>
            </div>
        </section>

        <!-- Clean Open Positions Directory (Ashby / Stripe Careers Style) -->
        <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
            <div class="mb-6 flex items-baseline justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">Posisi Terbuka</h2>
                    <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                        Menampilkan lowongan terbaru yang sedang menerima lamaran.
                    </p>
                </div>
                <Link
                    href="/jobs"
                    class="inline-flex items-center gap-1 text-xs font-medium text-brand-fg hover:underline"
                >
                    <span>Semua lowongan</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <div
                v-if="jobs.data.length"
                class="divide-y divide-zinc-200 overflow-hidden rounded-lg border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950"
            >
                <Link
                    v-for="job in jobs.data"
                    :key="job.id"
                    :href="job.url"
                    class="group flex flex-col justify-between gap-3 px-5 py-4 transition hover:bg-zinc-50 dark:hover:bg-zinc-900/70 sm:flex-row sm:items-center"
                >
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-sm font-semibold text-zinc-900 transition group-hover:text-brand-fg dark:text-zinc-100">
                                {{ job.title }}
                            </h3>
                            <span
                                v-if="job.is_featured"
                                class="rounded border border-brand/30 bg-brand/5 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-brand-fg"
                            >
                                Prioritas
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                            <span>{{ job.category_name }}</span>
                            <span>·</span>
                            <span class="inline-flex items-center gap-1">
                                <MapPin class="h-3 w-3" /> {{ job.location_name }}
                            </span>
                            <span>·</span>
                            <span>{{ job.work_setting_label }}</span>
                            <span>·</span>
                            <span>{{ job.job_type_label }}</span>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center justify-between gap-5 sm:justify-end">
                        <div class="text-left sm:text-right">
                            <p class="text-xs font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ job.salary_formatted }}</p>
                            <p class="text-[11px] text-zinc-500">{{ job.applications_count }} pelamar · {{ job.created_human }}</p>
                        </div>
                        <ArrowUpRight class="h-4 w-4 text-zinc-400 transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-brand-fg" />
                    </div>
                </Link>
            </div>

            <div
                v-else
                class="rounded-lg border border-dashed border-zinc-300 bg-white p-10 text-center text-sm text-zinc-500 dark:border-zinc-800 dark:bg-zinc-950"
            >
                Saat ini belum ada posisi yang dibuka.
            </div>
        </section>
    </div>
</template>
