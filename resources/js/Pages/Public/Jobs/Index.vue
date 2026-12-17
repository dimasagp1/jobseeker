<script setup>
import { reactive, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, MapPin, ArrowUpRight, RotateCcw } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

const props = defineProps({
    jobs: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    locations: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const form = reactive({
    keyword: String(props.filters.keyword ?? ''),
    category: props.filters.category ? String(props.filters.category) : '',
    location: props.filters.location ? String(props.filters.location) : '',
    work_setting: String(props.filters.work_setting ?? ''),
    job_type: String(props.filters.job_type ?? ''),
});

watch(
    () => props.filters,
    (f) => {
        form.keyword = String(f?.keyword ?? '');
        form.category = f?.category ? String(f.category) : '';
        form.location = f?.location ? String(f.location) : '';
        form.work_setting = String(f?.work_setting ?? '');
        form.job_type = String(f?.job_type ?? '');
    },
    { deep: true }
);

function applyFilters() {
    const params = {};
    Object.entries(form).forEach(([k, v]) => {
        if (v) params[k] = v;
    });
    router.get('/jobs', params, { preserveState: true, replace: true });
}

function resetFilters() {
    form.keyword = '';
    form.category = '';
    form.location = '';
    form.work_setting = '';
    form.job_type = '';
    applyFilters();
}
</script>

<template>
    <Head title="Lowongan Kerja" />
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
            <!-- Header -->
            <div class="mb-6 flex flex-wrap items-baseline justify-between gap-3 border-b border-zinc-200 pb-5 dark:border-zinc-800">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">Daftar Lowongan</h1>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                        Saring berdasarkan bidang, lokasi penempatan, dan sistem kerja.
                    </p>
                </div>
                <span class="text-xs font-medium tabular-nums text-zinc-500 dark:text-zinc-400">
                    {{ jobs.total }} posisi tersedia
                </span>
            </div>

            <!-- 2-Column Pro Job Board Layout (Left Sticky Filter Rail + Right Directory) -->
            <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">
                <!-- Left Filter Rail -->
                <aside class="space-y-4 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950 lg:sticky lg:top-20 lg:col-span-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Filter</h2>
                        <button
                            type="button"
                            @click="resetFilters"
                            class="inline-flex items-center gap-1 text-xs font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200"
                        >
                            <RotateCcw class="h-3 w-3" /> Reset
                        </button>
                    </div>

                    <form @submit.prevent="applyFilters" class="space-y-3.5 text-xs">
                        <div>
                            <label class="mb-1 block font-medium text-zinc-700 dark:text-zinc-300">Kata Kunci</label>
                            <div class="relative">
                                <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-zinc-400" />
                                <input
                                    v-model="form.keyword"
                                    type="text"
                                    placeholder="Judul posisi..."
                                    class="h-9 w-full rounded-md border-zinc-300 bg-white pl-8 text-xs focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block font-medium text-zinc-700 dark:text-zinc-300">Kategori</label>
                            <select
                                v-model="form.category"
                                @change="applyFilters"
                                class="h-9 w-full rounded-md border-zinc-300 bg-white text-xs focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            >
                                <option value="">Semua Kategori</option>
                                <option v-for="cat in categories" :key="cat.id" :value="String(cat.id)">{{ cat.name }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block font-medium text-zinc-700 dark:text-zinc-300">Lokasi Penempatan</label>
                            <select
                                v-model="form.location"
                                @change="applyFilters"
                                class="h-9 w-full rounded-md border-zinc-300 bg-white text-xs focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            >
                                <option value="">Semua Lokasi</option>
                                <option v-for="loc in locations" :key="loc.id" :value="String(loc.id)">{{ loc.name }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block font-medium text-zinc-700 dark:text-zinc-300">Sistem Kerja</label>
                            <select
                                v-model="form.work_setting"
                                @change="applyFilters"
                                class="h-9 w-full rounded-md border-zinc-300 bg-white text-xs focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            >
                                <option value="">Semua</option>
                                <option value="on_site">On-Site</option>
                                <option value="hybrid">Hybrid</option>
                                <option value="remote">Remote</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block font-medium text-zinc-700 dark:text-zinc-300">Tipe Kontrak</label>
                            <select
                                v-model="form.job_type"
                                @change="applyFilters"
                                class="h-9 w-full rounded-md border-zinc-300 bg-white text-xs focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            >
                                <option value="">Semua Tipe</option>
                                <option value="full_time">Penuh Waktu</option>
                                <option value="part_time">Paruh Waktu</option>
                                <option value="contract">Kontrak</option>
                                <option value="internship">Magang</option>
                                <option value="harian_lepas">Harian Lepas</option>
                            </select>
                        </div>

                        <button
                            type="submit"
                            class="h-9 w-full rounded-md bg-brand text-xs font-medium text-white transition hover:bg-brand-hover"
                        >
                            Terapkan Filter
                        </button>
                    </form>
                </aside>

                <!-- Right Job Directory -->
                <div class="space-y-4 lg:col-span-9">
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
                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                                    <span>{{ job.category_name }}</span>
                                    <span>·</span>
                                    <span class="inline-flex items-center gap-1"><MapPin class="h-3 w-3" /> {{ job.location_name }}</span>
                                    <span>·</span>
                                    <span>{{ job.work_setting_label }}</span>
                                    <span>·</span>
                                    <span>{{ job.job_type_label }}</span>
                                </div>
                                <p v-if="job.excerpt" class="line-clamp-1 pt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ job.excerpt }}
                                </p>
                            </div>

                            <div class="flex shrink-0 items-center justify-between gap-4 sm:justify-end">
                                <div class="text-left sm:text-right">
                                    <p class="text-xs font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ job.salary_formatted }}</p>
                                    <p class="text-[11px] text-zinc-500">
                                        {{ job.deadline_formatted ? `Tutup ${job.deadline_formatted}` : job.created_human }}
                                    </p>
                                </div>
                                <ArrowUpRight class="h-4 w-4 text-zinc-400 transition group-hover:text-brand-fg" />
                            </div>
                        </Link>
                    </div>

                    <div
                        v-else
                        class="rounded-lg border border-dashed border-zinc-300 bg-white p-12 text-center dark:border-zinc-800 dark:bg-zinc-950"
                    >
                        <p class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Tidak ada lowongan yang sesuai dengan filter saat ini.</p>
                        <button
                            type="button"
                            @click="resetFilters"
                            class="mt-3 rounded-md border border-zinc-300 px-3.5 py-1.5 text-xs font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-900"
                        >
                            Reset Filter
                        </button>
                    </div>

                    <!-- Pagination -->
                    <div v-if="jobs.links?.length > 3" class="flex flex-wrap justify-end gap-1 pt-2">
                        <template v-for="(link, idx) in jobs.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                v-html="link.label"
                                class="rounded-md border px-2.5 py-1 text-xs font-medium transition"
                                :class="
                                    link.active
                                        ? 'border-brand bg-brand text-white'
                                        : 'border-zinc-200 bg-white text-zinc-600 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300'
                                "
                            />
                            <span
                                v-else
                                v-html="link.label"
                                class="rounded-md border border-zinc-200 px-2.5 py-1 text-xs text-zinc-400 dark:border-zinc-800"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>
</template>
