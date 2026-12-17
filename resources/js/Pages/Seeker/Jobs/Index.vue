<script setup>
import { reactive, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, MapPin, Bookmark, ArrowUpRight, RotateCcw } from 'lucide-vue-next';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';

const props = defineProps({
    jobs: { type: Object, required: true },
    locations: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const form = reactive({
    keyword: String(props.filters.keyword ?? ''),
    category: props.filters.category ? String(props.filters.category) : '',
    location: props.filters.location ? String(props.filters.location) : '',
    work_setting: String(props.filters.work_setting ?? ''),
});

watch(
    () => props.filters,
    (f) => {
        form.keyword = String(f?.keyword ?? '');
        form.category = f?.category ? String(f.category) : '';
        form.location = f?.location ? String(f.location) : '';
        form.work_setting = String(f?.work_setting ?? '');
    },
    { deep: true }
);

function applyFilter() {
    const params = {};
    Object.entries(form).forEach(([k, v]) => {
        if (v) params[k] = v;
    });
    router.get('/seeker/jobs', params, { preserveState: true, replace: true });
}

function resetFilter() {
    form.keyword = '';
    form.category = '';
    form.location = '';
    form.work_setting = '';
    applyFilter();
}

function toggleSave(job) {
    if (job.is_saved) {
        router.delete(`/seeker/jobs/${job.id}/unsave`, { preserveScroll: true });
    } else {
        router.post(`/seeker/jobs/${job.id}/save`, {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Cari Lowongan" />
    <SeekerLayout>
        <div class="space-y-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-zinc-200 pb-4 dark:border-zinc-800">
                <div>
                    <h1 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">Cari Lowongan</h1>
                    <p class="mt-0.5 text-xs text-zinc-500">Simpan lowongan favorit atau lamar langsung dengan profil Anda.</p>
                </div>
                <span class="text-xs tabular-nums text-zinc-500">{{ jobs.total }} posisi aktif</span>
            </div>

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <!-- Filter Rail -->
                <aside class="space-y-3 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950 lg:sticky lg:top-20 lg:col-span-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Filter</span>
                        <button type="button" @click="resetFilter" class="inline-flex items-center gap-1 text-xs text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
                            <RotateCcw class="h-3 w-3" /> Reset
                        </button>
                    </div>
                    <form @submit.prevent="applyFilter" class="space-y-3 text-xs">
                        <div class="relative">
                            <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-zinc-400" />
                            <input v-model="form.keyword" type="text" placeholder="Cari posisi..." class="h-9 w-full rounded-md border-zinc-300 bg-white pl-8 text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                        </div>
                        <select v-model="form.category" @change="applyFilter" class="h-9 w-full rounded-md border-zinc-300 bg-white text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                            <option value="">Semua Kategori</option>
                            <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
                        </select>
                        <select v-model="form.location" @change="applyFilter" class="h-9 w-full rounded-md border-zinc-300 bg-white text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                            <option value="">Semua Lokasi</option>
                            <option v-for="l in locations" :key="l.id" :value="String(l.id)">{{ l.name }}</option>
                        </select>
                        <select v-model="form.work_setting" @change="applyFilter" class="h-9 w-full rounded-md border-zinc-300 bg-white text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                            <option value="">Semua Sistem Kerja</option>
                            <option value="on_site">On-Site</option>
                            <option value="hybrid">Hybrid</option>
                            <option value="remote">Remote</option>
                        </select>
                        <button type="submit" class="h-9 w-full rounded-md bg-brand font-medium text-white hover:bg-brand-hover">Terapkan</button>
                    </form>
                </aside>

                <!-- Jobs List -->
                <div class="space-y-4 lg:col-span-9">
                    <div v-if="jobs.data.length" class="divide-y divide-zinc-200 overflow-hidden rounded-lg border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950">
                        <div v-for="job in jobs.data" :key="job.id" class="flex flex-col justify-between gap-3 px-5 py-4 transition hover:bg-zinc-50 dark:hover:bg-zinc-900/60 sm:flex-row sm:items-center">
                            <div class="min-w-0 space-y-1">
                                <Link :href="`/seeker/jobs/${job.id}`" class="text-sm font-semibold text-zinc-900 hover:text-brand-fg dark:text-zinc-100">
                                    {{ job.title }}
                                </Link>
                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-zinc-500">
                                    <span>{{ job.category_name }}</span>
                                    <span>·</span>
                                    <span class="inline-flex items-center gap-1"><MapPin class="h-3 w-3" /> {{ job.location_name }}</span>
                                    <span>·</span>
                                    <span>{{ job.work_setting }}</span>
                                    <span>·</span>
                                    <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ job.salary_formatted }}</span>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <button
                                    type="button"
                                    @click="toggleSave(job)"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-md border transition"
                                    :class="job.is_saved ? 'border-brand bg-brand/10 text-brand-fg' : 'border-zinc-200 text-zinc-400 hover:text-zinc-900 dark:border-zinc-800'"
                                    :title="job.is_saved ? 'Hapus simpanan' : 'Simpan lowongan'"
                                >
                                    <Bookmark class="h-3.5 w-3.5" :class="job.is_saved ? 'fill-current' : ''" />
                                </button>
                                <Link :href="`/seeker/jobs/${job.id}`" class="inline-flex h-8 items-center gap-1 rounded-md bg-brand px-3 text-xs font-medium text-white hover:bg-brand-hover">
                                    <span>Detail</span>
                                    <ArrowUpRight class="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </div>
                    </div>
                    <div v-else class="rounded-lg border border-dashed border-zinc-300 bg-white p-10 text-center text-xs text-zinc-500 dark:border-zinc-800 dark:bg-zinc-950">
                        Tidak ada lowongan yang sesuai filter.
                    </div>
                </div>
            </div>
        </div>
    </SeekerLayout>
</template>
