<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, ArrowUpRight, AlertCircle } from 'lucide-vue-next';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';

const page = usePage();
const user = computed(() => page.props.auth?.user || {});

defineProps({
    metrics: { type: Object, required: true },
    testInvitation: { type: Object, default: null },
    recentApplications: { type: Array, default: () => [] },
    featuredJobs: { type: Array, default: () => [] },
});

const statusTone = (status) => {
    if (['accepted', 'test_completed'].includes(status)) return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300';
    if (['test_invited', 'test_in_progress', 'shortlisted', 'interview'].includes(status)) return 'border-brand/30 bg-brand/10 text-brand-fg';
    if (status === 'rejected') return 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300';
    return 'border-zinc-200 bg-zinc-50 text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400';
};
</script>

<template>
    <Head title="Dashboard Pelamar" />
    <SeekerLayout>
        <div class="space-y-6">
            <!-- Profile Greeting Strip -->
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex items-center gap-3.5">
                    <UserAvatar :src="user.avatar_url" :name="user.name" size="lg" />
                    <div>
                        <h1 class="text-base font-semibold tracking-tight text-zinc-950 dark:text-white">{{ user.name }}</h1>
                        <p class="text-xs text-zinc-500">{{ user.email }} · Kelengkapan profil {{ metrics.profileCompleteness ?? metrics.profileScore }}%</p>
                    </div>
                </div>
                <Link
                    href="/seeker/profile"
                    class="inline-flex h-8 items-center rounded-md border border-zinc-200 bg-white px-3 text-xs font-medium text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200"
                >
                    Kelola Profil &amp; Foto
                </Link>
            </div>

            <!-- Active Psychological Test Invitation Banner -->
            <div
                v-if="testInvitation"
                class="flex flex-col justify-between gap-3 rounded-lg border border-brand/40 bg-brand/5 p-4 sm:flex-row sm:items-center"
            >
                <div class="flex items-start gap-3">
                    <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-brand-fg" />
                    <div>
                        <p class="text-xs font-semibold text-zinc-950 dark:text-white">
                            {{ testInvitation.status === 'test_in_progress' ? 'Lanjutkan Tes Psikotes Anda' : 'Undangan Tes Psikotes Tersedia' }}
                            <span
                                v-if="testInvitation.is_internal_assessment"
                                class="ml-1.5 rounded border border-brand/30 bg-brand/10 px-1.5 py-0.5 text-[10px] font-semibold text-brand-fg"
                            >
                                Karyawan Internal
                            </span>
                        </p>
                        <p class="mt-0.5 text-xs text-zinc-600 dark:text-zinc-400">
                            {{ testInvitation.is_internal_assessment ? 'Sesi Asesmen:' : 'Posisi:' }}
                            <strong>{{ testInvitation.job_title }}</strong>.
                            <template v-if="testInvitation.expires_formatted">
                                Batas pengerjaan: <strong>{{ testInvitation.expires_formatted }}</strong>.
                            </template>
                            Selesaikan modul psikotes Anda melalui Assessment Center.
                        </p>
                    </div>
                </div>
                <Link
                    :href="testInvitation.target_url || `/seeker/applications/${testInvitation.id}`"
                    class="inline-flex h-8 shrink-0 items-center justify-center gap-1.5 rounded-md bg-brand px-3.5 text-xs font-medium text-white transition hover:bg-brand-hover"
                >
                    <span>Buka Assessment Center</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <!-- KPI Strip -->
            <dl class="grid grid-cols-2 divide-y divide-zinc-200 overflow-hidden rounded-lg border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950 lg:grid-cols-4 lg:divide-x lg:divide-y-0">
                <div class="p-4">
                    <dt class="text-xs text-zinc-500">Total Lamaran</dt>
                    <dd class="mt-1.5 text-2xl font-semibold tabular-nums text-zinc-950 dark:text-white">{{ metrics.totalApplications }}</dd>
                </div>
                <div class="p-4">
                    <dt class="text-xs text-zinc-500">Dalam Proses / Tes</dt>
                    <dd class="mt-1.5 text-2xl font-semibold tabular-nums text-brand-fg">{{ metrics.shortlistedApplications }}</dd>
                </div>
                <div class="p-4">
                    <dt class="text-xs text-zinc-500">Lowongan Tersimpan</dt>
                    <dd class="mt-1.5 flex items-baseline justify-between">
                        <span class="text-2xl font-semibold tabular-nums text-zinc-950 dark:text-white">{{ metrics.savedJobs }}</span>
                        <Link href="/seeker/saved-jobs" class="text-[11px] font-medium text-brand-fg hover:underline">Lihat →</Link>
                    </dd>
                </div>
                <div class="p-4">
                    <dt class="flex items-center justify-between text-xs text-zinc-500">
                        <span>Kelengkapan Profil</span>
                        <strong class="tabular-nums text-zinc-900 dark:text-zinc-100">{{ metrics.profileScore }}%</strong>
                    </dt>
                    <dd class="mt-2 space-y-2">
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                            <div class="h-full rounded-full bg-brand" :style="{ width: metrics.profileScore + '%' }" />
                        </div>
                        <Link href="/seeker/profile" class="inline-block text-[11px] font-medium text-brand-fg hover:underline">
                            {{ metrics.profileScore < 100 ? 'Lengkapi profil & CV →' : 'Kelola portofolio →' }}
                        </Link>
                    </dd>
                </div>
            </dl>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Recent Applications -->
                <section class="overflow-hidden rounded-lg border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950 lg:col-span-7">
                    <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                        <h2 class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">Aktivitas Lamaran</h2>
                        <Link href="/seeker/applications" class="text-xs font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">Lihat Semua</Link>
                    </div>
                    <div v-if="recentApplications.length" class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        <Link
                            v-for="app in recentApplications"
                            :key="app.id"
                            :href="`/seeker/applications/${app.id}`"
                            class="flex items-center justify-between gap-3 px-4 py-3 text-xs transition hover:bg-zinc-50 dark:hover:bg-zinc-900/60"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-zinc-900 dark:text-zinc-100">{{ app.job_title }}</p>
                                <p class="truncate text-[11px] text-zinc-500">{{ app.location }} · {{ app.created_formatted }}</p>
                            </div>
                            <span class="shrink-0 rounded border px-2 py-0.5 text-[11px] font-medium" :class="statusTone(app.status)">
                                {{ app.status_label }}
                            </span>
                        </Link>
                    </div>
                    <div v-else class="p-8 text-center text-xs text-zinc-500">
                        Belum ada lamaran.
                        <Link href="/seeker/jobs" class="ml-1 font-medium text-brand-fg hover:underline">Cari lowongan sekarang →</Link>
                    </div>
                </section>

                <!-- Featured Jobs -->
                <section class="overflow-hidden rounded-lg border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950 lg:col-span-5">
                    <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                        <h2 class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">Rekomendasi Lowongan</h2>
                        <Link href="/seeker/jobs" class="text-xs font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">Semua</Link>
                    </div>
                    <div v-if="featuredJobs.length" class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        <Link
                            v-for="job in featuredJobs"
                            :key="job.id"
                            :href="`/seeker/jobs/${job.id}`"
                            class="group flex items-center justify-between gap-3 px-4 py-3 text-xs transition hover:bg-zinc-50 dark:hover:bg-zinc-900/60"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-zinc-900 group-hover:text-brand-fg dark:text-zinc-100">{{ job.title }}</p>
                                <p class="truncate text-[11px] text-zinc-500">{{ job.location_name }} · {{ job.salary_formatted }}</p>
                            </div>
                            <ArrowUpRight class="h-3.5 w-3.5 shrink-0 text-zinc-400" />
                        </Link>
                    </div>
                    <div v-else class="p-8 text-center text-xs text-zinc-500">Lihat seluruh posisi aktif di menu Lowongan.</div>
                </section>
            </div>
        </div>
    </SeekerLayout>
</template>
