<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { Trash2, ArrowUpRight } from 'lucide-vue-next';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';

defineProps({
    savedJobs: { type: Object, required: true },
});

function unsave(job) {
    router.delete(`/seeker/jobs/${job.id}/unsave`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Lowongan Tersimpan" />
    <SeekerLayout>
        <div class="space-y-5">
            <div class="border-b border-zinc-200 pb-4 dark:border-zinc-800">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">Lowongan Tersimpan</h1>
                <p class="mt-0.5 text-xs text-zinc-500">Daftar posisi yang Anda tandai untuk dilamar nanti.</p>
            </div>

            <div v-if="savedJobs.data.length" class="divide-y divide-zinc-200 overflow-hidden rounded-lg border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950">
                <div v-for="job in savedJobs.data" :key="job.id" class="flex flex-col justify-between gap-3 px-5 py-4 text-xs sm:flex-row sm:items-center">
                    <div>
                        <Link :href="`/seeker/jobs/${job.id}`" class="text-sm font-semibold text-zinc-900 hover:text-brand-fg dark:text-zinc-100">
                            {{ job.title }}
                        </Link>
                        <p class="mt-0.5 text-zinc-500">{{ job.location_name }} · {{ job.salary_formatted }} · Batas {{ job.deadline_formatted }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="unsave(job)" class="inline-flex h-8 items-center gap-1 rounded-md border border-zinc-200 px-2.5 text-zinc-500 hover:text-rose-600 dark:border-zinc-800">
                            <Trash2 class="h-3.5 w-3.5" /> Hapus
                        </button>
                        <Link v-if="job.is_active" :href="`/seeker/jobs/${job.id}`" class="inline-flex h-8 items-center gap-1 rounded-md bg-brand px-3 font-medium text-white hover:bg-brand-hover">
                            <span>Buka</span>
                            <ArrowUpRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>
            </div>
            <div v-else class="rounded-lg border border-dashed border-zinc-300 bg-white p-10 text-center text-xs text-zinc-500 dark:border-zinc-800 dark:bg-zinc-950">
                Belum ada lowongan tersimpan.
                <Link href="/seeker/jobs" class="ml-1 font-medium text-brand-fg hover:underline">Eksplorasi lowongan →</Link>
            </div>
        </div>
    </SeekerLayout>
</template>
