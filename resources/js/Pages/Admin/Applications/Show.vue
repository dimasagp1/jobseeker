<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Download } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';
import PsychologicalReportView from '@/Components/PsychologicalReportView.vue';
import UserAvatar from '@/Components/UserAvatar.vue';

const props = defineProps({
    application: { type: Object, required: true },
});

const section = ref('psychological');

const statusForm = useForm({
    status: props.application.status,
    notes: props.application.notes || '',
});

function updateStatus() {
    statusForm.post(`/admin/applications/${props.application.id}/status`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="`Review ${application.candidate.name}`" />
    <WorkspaceLayout :title="`Review Kandidat: ${application.candidate.name}`">
        <div class="mx-auto max-w-6xl space-y-5 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 print:hidden">
                <Link href="/admin/applications" class="inline-flex items-center gap-1.5 font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
                    <ArrowLeft class="h-3.5 w-3.5" /> Kembali ke Data Lamaran
                </Link>
                <div class="flex items-center gap-2">
                    <a
                        v-if="application.has_cv"
                        :href="application.download_cv_url"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-zinc-200 bg-white px-3 font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200"
                    >
                        <Download class="h-3.5 w-3.5" /> Unduh CV
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <!-- Left Candidate & Status Rail (hidden on print) -->
                <aside class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 print:hidden dark:border-zinc-800 dark:bg-zinc-950 lg:sticky lg:top-20 lg:col-span-4">
                    <div class="border-b border-zinc-200 pb-4 dark:border-zinc-800">
                        <div class="flex items-center gap-3">
                            <UserAvatar :src="application.candidate.avatar_url" :name="application.candidate.name" size="lg" />
                            <div class="min-w-0">
                                <h2 class="truncate text-base font-semibold text-zinc-950 dark:text-white">{{ application.candidate.name }}</h2>
                                <p class="truncate text-zinc-500">{{ application.candidate.email }}</p>
                            </div>
                        </div>
                        <p class="mt-3 font-medium text-brand-fg">{{ application.job.title }}</p>
                        <p class="text-[11px] text-zinc-500">{{ application.job.location }} · Melamar {{ application.created_formatted }}</p>
                    </div>

                    <form @submit.prevent="updateStatus" class="space-y-3">
                        <div>
                            <label class="mb-1 block font-medium text-zinc-700 dark:text-zinc-300">Status Seleksi</label>
                            <select v-model="statusForm.status" class="h-9 w-full rounded-md border-zinc-300 bg-white px-2.5 text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                                <option value="pending">Pending</option>
                                <option value="reviewed">Ditinjau</option>
                                <option value="test_invited">Undang Tes Psikotes</option>
                                <option value="test_in_progress">Sedang Tes</option>
                                <option value="test_completed">Tes Selesai</option>
                                <option value="shortlisted">Shortlisted</option>
                                <option value="interview">Wawancara (Interview)</option>
                                <option value="accepted">Diterima</option>
                                <option value="rejected">Ditolak</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block font-medium text-zinc-700 dark:text-zinc-300">Catatan Evaluasi HR</label>
                            <textarea v-model="statusForm.notes" rows="3" placeholder="Catatan hasil psikotes / jadwal wawancara..." class="w-full rounded-md border-zinc-300 bg-white px-2.5 py-2 text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                        </div>
                        <button type="submit" :disabled="statusForm.processing" class="h-9 w-full rounded-md bg-brand font-semibold text-white hover:bg-brand-hover disabled:opacity-60">
                            {{ statusForm.processing ? 'Memperbarui...' : 'Simpan Status' }}
                        </button>
                    </form>
                </aside>

                <!-- Right Main Panel -->
                <section class="rounded-lg border border-zinc-200 bg-white p-5 print:col-span-12 print:border-0 print:p-0 dark:border-zinc-800 dark:bg-zinc-950 lg:col-span-8">
                    <!-- Top Level Switcher: Hasil Psikotes vs Profil & CV -->
                    <div class="mb-5 flex gap-2 border-b border-zinc-200 pb-3 print:hidden dark:border-zinc-800">
                        <button
                            type="button"
                            @click="section = 'psychological'"
                            class="rounded-md px-3.5 py-1.5 text-xs font-semibold transition"
                            :class="section === 'psychological' ? 'bg-brand text-white' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-900'"
                        >
                            Hasil Psikotes (4 Modul)
                        </button>
                        <button
                            type="button"
                            @click="section = 'profile'"
                            class="rounded-md px-3.5 py-1.5 text-xs font-semibold transition"
                            :class="section === 'profile' ? 'bg-brand text-white' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-900'"
                        >
                            Profil, CV & Referensi
                        </button>
                    </div>

                    <PsychologicalReportView
                        v-if="section === 'psychological'"
                        :psychological="application.psychological"
                        :candidate="application.candidate"
                        :job="application.job"
                    />

                    <!-- Profile, CV & References -->
                    <div v-else class="space-y-5 print:hidden">
                        <dl class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div><dt class="text-zinc-500">Telepon</dt><dd class="mt-0.5 font-medium">{{ application.candidate.phone }}</dd></div>
                            <div><dt class="text-zinc-500">Domisili</dt><dd class="mt-0.5 font-medium">{{ application.candidate.city }}</dd></div>
                            <div><dt class="text-zinc-500">Pendidikan</dt><dd class="mt-0.5 font-medium uppercase">{{ application.candidate.education_level }}</dd></div>
                        </dl>

                        <div v-if="application.cover_letter" class="border-t border-zinc-200 pt-4 dark:border-zinc-800">
                            <h3 class="mb-1.5 font-semibold text-zinc-900 dark:text-zinc-100">Surat Lamaran</h3>
                            <p class="whitespace-pre-line leading-relaxed text-zinc-600 dark:text-zinc-300">{{ application.cover_letter }}</p>
                        </div>

                        <div v-if="application.references?.length" class="border-t border-zinc-200 pt-4 dark:border-zinc-800">
                            <h3 class="mb-2 font-semibold text-zinc-900 dark:text-zinc-100">Referensi Kerja</h3>
                            <div class="divide-y divide-zinc-200 rounded-md border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-800">
                                <div v-for="refItem in application.references" :key="refItem.id" class="p-3">
                                    <p class="font-semibold">{{ refItem.name }} <span class="font-normal text-zinc-500">({{ refItem.type }})</span></p>
                                    <p class="text-zinc-500">{{ refItem.position }} · {{ refItem.company }} · {{ refItem.phone }}</p>
                                </div>
                            </div>
                        </div>

                        <div v-if="application.cv_url" class="border-t border-zinc-200 pt-4 dark:border-zinc-800">
                            <div class="mb-2 flex items-center justify-between">
                                <h3 class="font-semibold text-zinc-900 dark:text-zinc-100">Pratinjau Dokumen CV</h3>
                                <a :href="application.download_cv_url" class="font-medium text-brand-fg hover:underline">Unduh PDF →</a>
                            </div>
                            <iframe :src="application.cv_url" class="h-[480px] w-full rounded-md border border-zinc-200 dark:border-zinc-800" />
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </WorkspaceLayout>
</template>
