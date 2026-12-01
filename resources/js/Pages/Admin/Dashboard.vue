<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowUpRight, Plus } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';

const props = defineProps({
    metrics: { type: Object, required: true },
    recentJobs: { type: Array, default: () => [] },
    recentApplications: { type: Array, default: () => [] },
    funnel: { type: Array, default: () => [] },
});

const page = usePage();
const isSuperAdmin = computed(() => Boolean(page.props.auth?.user?.is_superadmin));

const maxFunnel = computed(() => Math.max(1, ...props.funnel.map((f) => f.count)));

const statusTone = (status) => {
    const map = {
        published: 'text-emerald-700 bg-emerald-50 border-emerald-200 dark:text-emerald-300 dark:bg-emerald-950/60 dark:border-emerald-900',
        draft: 'text-amber-700 bg-amber-50 border-amber-200 dark:text-amber-300 dark:bg-amber-950/60 dark:border-amber-900',
        closed: 'text-zinc-600 bg-zinc-100 border-zinc-200 dark:text-zinc-400 dark:bg-zinc-900 dark:border-zinc-800',
        expired: 'text-zinc-600 bg-zinc-100 border-zinc-200 dark:text-zinc-400 dark:bg-zinc-900 dark:border-zinc-800',
        pending: 'text-amber-700 bg-amber-50 border-amber-200 dark:text-amber-300 dark:bg-amber-950/60 dark:border-amber-900',
        accepted: 'text-emerald-700 bg-emerald-50 border-emerald-200 dark:text-emerald-300 dark:bg-emerald-950/60 dark:border-emerald-900',
        rejected: 'text-rose-700 bg-rose-50 border-rose-200 dark:text-rose-300 dark:bg-rose-950/60 dark:border-rose-900',
    };
    return map[status] || 'text-zinc-700 bg-zinc-100 border-zinc-200 dark:text-zinc-300 dark:bg-zinc-900 dark:border-zinc-800';
};
</script>

<template>
    <Head title="Dashboard" />
    <WorkspaceLayout :title="isSuperAdmin ? 'Dashboard Superadmin' : 'Dashboard Rekrutmen'">
        <div class="mx-auto max-w-6xl space-y-6">
            <!-- Header Action Bar -->
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">
                        Ringkasan Operasional
                    </h2>
                    <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                        Pantau aktivitas pelamar, status lowongan, dan progres seleksi secara langsung.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <Link
                        href="/admin/jobs/create"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md bg-brand px-3 text-xs font-medium text-white transition hover:bg-brand-hover"
                    >
                        <Plus class="h-3.5 w-3.5" />
                        <span>Buat Lowongan</span>
                    </Link>
                </div>
            </div>

            <!-- 4 Crisp Hairline KPI Strip -->
            <dl class="grid grid-cols-2 divide-y divide-zinc-200 overflow-hidden rounded-lg border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950 lg:grid-cols-4 lg:divide-x lg:divide-y-0">
                <div class="p-4">
                    <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Total Pelamar</dt>
                    <dd class="mt-1.5 flex items-baseline justify-between">
                        <span class="text-2xl font-semibold tabular-nums text-zinc-950 dark:text-white">{{ metrics.totalSeekers }}</span>
                        <span class="text-[11px] font-medium text-zinc-500">+{{ metrics.newUsersToday }} hari ini</span>
                    </dd>
                </div>
                <div class="p-4">
                    <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Lowongan Aktif</dt>
                    <dd class="mt-1.5 flex items-baseline justify-between">
                        <span class="text-2xl font-semibold tabular-nums text-zinc-950 dark:text-white">{{ metrics.activeJobs }}</span>
                        <span class="text-[11px] font-medium text-zinc-500">dari {{ metrics.totalJobs }} total</span>
                    </dd>
                </div>
                <div class="p-4">
                    <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Lamaran Masuk</dt>
                    <dd class="mt-1.5 flex items-baseline justify-between">
                        <span class="text-2xl font-semibold tabular-nums text-zinc-950 dark:text-white">{{ metrics.totalApplications }}</span>
                        <span class="text-[11px] font-medium text-brand-fg">{{ metrics.pendingApplications }} pending</span>
                    </dd>
                </div>
                <div class="p-4">
                    <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">
                        {{ isSuperAdmin ? 'Staf Admin & SA' : 'Draft Lowongan' }}
                    </dt>
                    <dd class="mt-1.5 flex items-baseline justify-between">
                        <span class="text-2xl font-semibold tabular-nums text-zinc-950 dark:text-white">
                            {{ isSuperAdmin ? metrics.totalStaff : metrics.draftJobs }}
                        </span>
                        <Link
                            :href="isSuperAdmin ? '/admin/users' : '/admin/jobs'"
                            class="text-[11px] font-medium text-brand-fg hover:underline"
                        >
                            Kelola →
                        </Link>
                    </dd>
                </div>
            </dl>

            <!-- Recruitment Funnel -->
            <section class="rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Funnel Seleksi</h3>
                    <Link href="/admin/applications" class="text-xs font-medium text-brand-fg hover:underline">Lihat semua lamaran</Link>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-5">
                    <div v-for="stage in funnel" :key="stage.label" class="space-y-1.5">
                        <div class="flex items-baseline justify-between text-xs">
                            <span class="truncate text-zinc-600 dark:text-zinc-400">{{ stage.label }}</span>
                            <span class="font-semibold tabular-nums text-zinc-950 dark:text-white">{{ stage.count }}</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                            <div
                                class="h-full rounded-full bg-brand transition-all"
                                :style="{ width: `${Math.round((stage.count / maxFunnel) * 100)}%` }"
                            />
                        </div>
                    </div>
                </div>
            </section>

            <!-- Two-Column Recent Tables -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Recent Applications -->
                <section class="overflow-hidden rounded-lg border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950 lg:col-span-6">
                    <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                        <h3 class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">Lamaran Terbaru</h3>
                        <Link href="/admin/applications" class="text-xs font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">Semua</Link>
                    </div>
                    <div v-if="recentApplications.length" class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        <Link
                            v-for="app in recentApplications"
                            :key="app.id"
                            :href="`/admin/applications/${app.id}`"
                            class="flex items-center justify-between gap-3 px-4 py-3 text-xs transition hover:bg-zinc-50 dark:hover:bg-zinc-900/60"
                        >
                            <div class="flex min-w-0 items-center gap-2.5">
                                <UserAvatar :src="app.candidate_avatar_url" :name="app.candidate_name" size="sm" />
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-zinc-900 dark:text-zinc-100">{{ app.candidate_name }}</p>
                                    <p class="truncate text-[11px] text-zinc-500">{{ app.job_title }} · {{ app.created_human }}</p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded border px-2 py-0.5 text-[11px] font-medium" :class="statusTone(app.status)">
                                {{ app.status_label }}
                            </span>
                        </Link>
                    </div>
                    <div v-else class="p-8 text-center text-xs text-zinc-500">Belum ada lamaran masuk.</div>
                </section>

                <!-- Recent Jobs -->
                <section class="overflow-hidden rounded-lg border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950 lg:col-span-6">
                    <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                        <h3 class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">Lowongan Terakhir</h3>
                        <Link href="/admin/jobs" class="text-xs font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">Semua</Link>
                    </div>
                    <div v-if="recentJobs.length" class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        <Link
                            v-for="job in recentJobs"
                            :key="job.id"
                            :href="`/admin/jobs/${job.id}`"
                            class="group flex items-center justify-between gap-3 px-4 py-3 text-xs transition hover:bg-zinc-50 dark:hover:bg-zinc-900/60"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-zinc-900 group-hover:text-brand-fg dark:text-zinc-100">{{ job.title }}</p>
                                <p class="truncate text-[11px] text-zinc-500">{{ job.location }} · {{ job.applications_count }} pelamar · {{ job.created_human }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <span class="rounded border px-2 py-0.5 text-[11px] font-medium uppercase" :class="statusTone(job.status)">
                                    {{ job.status }}
                                </span>
                                <ArrowUpRight class="h-3.5 w-3.5 text-zinc-400" />
                            </div>
                        </Link>
                    </div>
                    <div v-else class="p-8 text-center text-xs text-zinc-500">Belum ada lowongan dibuat.</div>
                </section>
            </div>
        </div>
    </WorkspaceLayout>
</template>
