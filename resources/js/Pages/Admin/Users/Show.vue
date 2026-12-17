<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowUpRight, ExternalLink, FileText } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import CandidateProfileDetails from '@/Components/CandidateProfileDetails.vue';
import { useListReturnUrl } from '@/composables/useListFilterMemory';

defineProps({
    candidate: { type: Object, required: true },
});

const backUrl = useListReturnUrl('/admin/users');
</script>

<template>
    <Head :title="`Profil ${candidate.name}`" />
    <WorkspaceLayout title="Detail Profil Pelamar">
        <div class="mx-auto max-w-4xl space-y-6 text-xs">
            <Link :href="backUrl" class="inline-flex items-center gap-1.5 font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
                <ArrowLeft class="h-3.5 w-3.5" /> Kembali ke Manajemen Pengguna
            </Link>

            <!-- Header & Biodata Lengkap -->
            <div class="space-y-5 rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-zinc-200 pb-5 dark:border-zinc-800">
                    <div class="flex items-center gap-4">
                        <UserAvatar :src="candidate.avatar_url" :name="candidate.name" size="xl" />
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ candidate.name }}</h2>
                                <span
                                    class="rounded border px-2 py-0.5 text-[10px] font-semibold"
                                    :class="candidate.is_active
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'
                                        : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300'"
                                >
                                    {{ candidate.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <p class="mt-0.5 text-zinc-500">{{ candidate.email }} · Bergabung {{ candidate.created_formatted }}</p>
                            <a
                                v-if="candidate.resume_url"
                                :href="candidate.resume_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="mt-2 inline-flex items-center gap-1.5 font-medium text-brand-fg hover:underline"
                            >
                                <FileText class="h-3.5 w-3.5" />
                                <span>Lihat / Unduh CV ({{ candidate.resume_filename }})</span>
                                <ExternalLink class="h-3 w-3" />
                            </a>
                        </div>
                    </div>

                    <div class="w-40">
                        <div class="flex justify-between text-[11px] font-medium">
                            <span class="text-zinc-500">Kelengkapan Profil</span>
                            <strong class="tabular-nums text-brand-fg">{{ candidate.completeness ?? 0 }}%</strong>
                        </div>
                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
                            <div class="h-full rounded-full bg-brand" :style="{ width: `${candidate.completeness ?? 0}%` }" />
                        </div>
                    </div>
                </div>

                <CandidateProfileDetails
                    v-if="candidate.has_profile"
                    :candidate="candidate"
                    :show-empty-sections="true"
                />
                <p v-else class="text-zinc-500">Pelamar belum melengkapi biodata profil.</p>

                <!-- Pratinjau CV PDF (jika ada) -->
                <div v-if="candidate.resume_url && candidate.resume_is_pdf" class="border-t border-zinc-200 pt-5 dark:border-zinc-800">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="font-semibold text-zinc-900 dark:text-zinc-100">Pratinjau Dokumen CV</h3>
                        <a :href="candidate.resume_url" target="_blank" rel="noopener noreferrer" class="font-medium text-brand-fg hover:underline">
                            Buka di Tab Baru →
                        </a>
                    </div>
                    <iframe :src="candidate.resume_url" class="h-[440px] w-full rounded-md border border-zinc-200 dark:border-zinc-800" />
                </div>
            </div>

            <!-- Riwayat Lamaran Pelamar -->
            <div v-if="candidate.applications?.length" class="rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <h3 class="mb-3 text-sm font-semibold text-zinc-950 dark:text-white">
                    Riwayat Lamaran ({{ candidate.applications.length }})
                </h3>
                <div class="divide-y divide-zinc-200 rounded-md border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-800">
                    <div
                        v-for="app in candidate.applications"
                        :key="app.id"
                        class="flex flex-wrap items-center justify-between gap-2 px-4 py-3"
                    >
                        <div>
                            <p class="font-semibold text-zinc-900 dark:text-zinc-100">{{ app.job_title }}</p>
                            <p class="text-[11px] text-zinc-500">Dikirim {{ app.created_formatted }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded border border-zinc-200 bg-zinc-50 px-2 py-0.5 text-[11px] font-medium dark:border-zinc-800 dark:bg-zinc-900">
                                {{ app.status_label }}
                            </span>
                            <Link
                                :href="`/admin/applications/${app.id}`"
                                class="inline-flex items-center gap-1 rounded-md border border-zinc-200 px-2.5 py-1 font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-900"
                            >
                                <span>Review</span>
                                <ArrowUpRight class="h-3.5 w-3.5" />
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </WorkspaceLayout>
</template>
