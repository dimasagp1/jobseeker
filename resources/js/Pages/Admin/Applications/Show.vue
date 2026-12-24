<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Clock,
    Download,
    ExternalLink,
    FileText,
    Lock,
    Mail,
    MessageCircle,
    Unlock,
    Users,
} from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';
import PsychologicalReportView from '@/Components/PsychologicalReportView.vue';
import ApplicationQuestionnaireView from '@/Components/ApplicationQuestionnaireView.vue';
import CandidateProfileDetails from '@/Components/CandidateProfileDetails.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { getListReturnUrl } from '@/composables/useListFilterMemory';

const props = defineProps({
    application: { type: Object, required: true },
});

const backUrl = computed(() => {
    const listPath = props.application.is_internal_assessment ? '/admin/assessments' : '/admin/applications';
    return getListReturnUrl(listPath, props.application.back_url || listPath);
});

const getInitialSection = () => {
    if (typeof window !== 'undefined') {
        const tab = new URLSearchParams(window.location.search).get('tab');
        if (['psychological', 'questionnaire', 'profile'].includes(tab)) {
            return tab;
        }
    }
    return 'psychological';
};

const section = ref(getInitialSection());

const statusForm = useForm({
    status: props.application.status,
    test_expires_at: props.application.test_expires_at || '',
    notes: props.application.notes || '',
});

watch(
    () => [props.application.status, props.application.test_expires_at, props.application.notes],
    ([newStatus, newExpiresAt, newNotes]) => {
        statusForm.status = newStatus;
        statusForm.test_expires_at = newExpiresAt || '';
        statusForm.notes = newNotes || '';
    }
);

const showTestDeadlineField = computed(() => ['test_invited', 'test_in_progress'].includes(statusForm.status));
const isTestDeadlineRequired = computed(() => !props.application.is_internal_assessment && showTestDeadlineField.value);

function updateStatus() {
    statusForm.post(`/admin/applications/${props.application.id}/status`, {
        preserveScroll: true,
    });
}

function toggleTestAccess() {
    router.post(`/admin/assessments/${props.application.id}/toggle-access`, {}, { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Review ${application.candidate.name}`" />
    <WorkspaceLayout :title="`Review Kandidat: ${application.candidate.name}`">
        <div class="mx-auto max-w-6xl space-y-5 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 print:hidden">
                <Link :href="backUrl" class="inline-flex items-center gap-1.5 font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
                    <ArrowLeft class="h-3.5 w-3.5" /> {{ application.is_internal_assessment ? 'Kembali ke Psikotes Karyawan' : 'Kembali ke Data Lamaran' }}
                </Link>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        v-if="application.has_cover_letter_file && application.download_cover_letter_url"
                        :href="application.download_cover_letter_url"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-zinc-200 bg-white px-3 font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                    >
                        <FileText class="h-3.5 w-3.5" /> Unduh Surat Lamaran
                    </a>
                    <a
                        v-if="application.has_cv"
                        :href="application.download_cv_url"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-zinc-200 bg-white px-3 font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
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
                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            <p class="font-medium text-brand-fg">{{ application.job.title }}</p>
                            <span
                                v-if="application.is_internal_assessment"
                                class="rounded border border-brand/30 bg-brand/10 px-1.5 py-0.5 text-[10px] font-semibold text-brand-fg"
                            >
                                Karyawan Internal
                            </span>
                        </div>
                        <p class="text-[11px] text-zinc-500">
                            {{ application.job.location }} · {{ application.is_internal_assessment ? 'Dibuka' : 'Melamar' }} {{ application.created_formatted }}
                        </p>
                    </div>

                    <!-- Kendali Akses Psikotes (untuk Karyawan Internal maupun Lamaran) -->
                    <div
                        v-if="application.is_internal_assessment || ['test_invited', 'test_in_progress', 'test_completed'].includes(application.status)"
                        class="space-y-2.5 rounded-md border border-zinc-200 bg-zinc-50/80 p-3 dark:border-zinc-800 dark:bg-zinc-900/60"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-zinc-800 dark:text-zinc-200">Akses Psikotes</span>
                            <span
                                class="rounded border px-1.5 py-0.5 text-[10px] font-semibold"
                                :class="!application.test_access_enabled
                                    ? 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300'
                                    : application.is_test_expired && application.status !== 'test_completed'
                                        ? 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-300'
                                        : 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'"
                            >
                                {{
                                    !application.test_access_enabled
                                        ? 'Dikunci'
                                        : application.is_test_expired && application.status !== 'test_completed'
                                            ? 'Kedaluwarsa'
                                            : 'Diizinkan'
                                }}
                            </span>
                        </div>
                        <div v-if="application.test_progress?.has_tests" class="space-y-1">
                            <div class="flex items-center justify-between text-[11px] text-zinc-600 dark:text-zinc-300">
                                <span>Progres Pengerjaan</span>
                                <span class="font-semibold tabular-nums">
                                    {{ application.test_progress.completed }}/{{ application.test_progress.total }} modul ({{ application.test_progress.percent }}%)
                                </span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
                                <div
                                    class="h-full rounded-full transition-all"
                                    :class="application.test_progress.is_done ? 'bg-emerald-500' : 'bg-brand'"
                                    :style="{ width: `${application.test_progress.percent}%` }"
                                />
                            </div>
                        </div>
                        <p
                            v-if="application.test_expires_formatted"
                            class="flex items-center gap-1 text-[11px]"
                            :class="application.is_test_expired && application.status !== 'test_completed' ? 'font-medium text-amber-600 dark:text-amber-400' : 'text-zinc-500'"
                        >
                            <Clock class="h-3 w-3" />
                            <span>Batas: {{ application.test_expires_formatted }}</span>
                        </p>
                        <button
                            type="button"
                            @click="toggleTestAccess"
                            class="inline-flex h-8 w-full items-center justify-center gap-1.5 rounded-md border text-xs font-semibold transition"
                            :class="application.test_access_enabled
                                ? 'border-rose-200 bg-white text-rose-700 hover:bg-rose-50 dark:border-rose-900 dark:bg-zinc-950 dark:text-rose-300 dark:hover:bg-rose-950/50'
                                : 'border-emerald-200 bg-emerald-600 text-white hover:bg-emerald-700'"
                        >
                            <Lock v-if="application.test_access_enabled" class="h-3.5 w-3.5" />
                            <Unlock v-else class="h-3.5 w-3.5" />
                            <span>{{ application.test_access_enabled ? 'Kunci Akses Psikotes' : 'Buka Akses Psikotes' }}</span>
                        </button>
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
                        <div
                            v-if="showTestDeadlineField"
                            class="space-y-1.5 rounded-md border border-brand/30 bg-brand/5 p-3"
                        >
                            <label class="flex items-center gap-1 font-medium text-zinc-800 dark:text-zinc-200">
                                <Clock class="h-3.5 w-3.5 text-brand-fg" />
                                <span>
                                    Tenggat Waktu Psikotes (WIB)
                                    <span v-if="isTestDeadlineRequired" class="text-rose-500">*</span>
                                </span>
                            </label>
                            <input
                                v-model="statusForm.test_expires_at"
                                type="datetime-local"
                                :required="isTestDeadlineRequired"
                                class="h-9 w-full rounded-md border-zinc-300 bg-white px-2.5 text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            />
                            <p v-if="statusForm.errors.test_expires_at" class="text-[11px] font-medium text-rose-600 dark:text-rose-400">
                                {{ statusForm.errors.test_expires_at }}
                            </p>
                            <p v-else class="text-[11px] text-zinc-500">
                                {{
                                    isTestDeadlineRequired
                                        ? 'Wajib diisi. Setelah melewati batas waktu ini, akses psikotes otomatis tertutup.'
                                        : 'Opsional untuk sesi karyawan internal. Kosongkan bila tanpa batas waktu.'
                                }}
                            </p>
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
                    <!-- Top Level Switcher: Psikotes, Kuesioner, Profil & CV -->
                    <div class="mb-5 flex flex-wrap gap-2 border-b border-zinc-200 pb-3 print:hidden dark:border-zinc-800">
                        <button
                            type="button"
                            @click="section = 'psychological'"
                            class="rounded-md px-3.5 py-1.5 text-xs font-semibold transition"
                            :class="section === 'psychological' ? 'bg-brand text-white' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-900'"
                        >
                            Hasil Psikotes ({{ application.required_tests?.length || 4 }} Modul)
                        </button>
                        <button
                            v-if="!application.is_internal_assessment"
                            type="button"
                            @click="section = 'questionnaire'"
                            class="inline-flex items-center gap-1.5 rounded-md px-3.5 py-1.5 text-xs font-semibold transition"
                            :class="section === 'questionnaire' ? 'bg-brand text-white' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-900'"
                        >
                            <span>Kuesioner Pelamar</span>
                            <span
                                class="rounded px-1.5 py-0.5 text-[10px] tabular-nums"
                                :class="section === 'questionnaire'
                                    ? 'bg-white/20 text-white'
                                    : application.questionnaire?.has_answers
                                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                                        : 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400'"
                            >
                                {{ application.questionnaire?.has_answers ? `${application.questionnaire.answered}/${application.questionnaire.total}` : 'Kosong' }}
                            </span>
                        </button>
                        <button
                            type="button"
                            @click="section = 'profile'"
                            class="inline-flex items-center gap-1.5 rounded-md px-3.5 py-1.5 text-xs font-semibold transition"
                            :class="section === 'profile' ? 'bg-brand text-white' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-900'"
                        >
                            <span>Profil, CV & Referensi</span>
                            <span
                                v-if="application.references?.length"
                                class="rounded px-1.5 py-0.5 text-[10px] tabular-nums"
                                :class="section === 'profile' ? 'bg-white/20 text-white' : 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300'"
                            >
                                {{ application.references.length }} ref
                            </span>
                        </button>
                    </div>

                    <!-- Tab 1: Hasil Psikotes -->
                    <PsychologicalReportView
                        v-if="section === 'psychological'"
                        :psychological="application.psychological"
                        :candidate="application.candidate"
                        :job="application.job"
                        :required-tests="application.required_tests"
                    />

                    <!-- Tab 2: Kuesioner Pelamar -->
                    <ApplicationQuestionnaireView
                        v-else-if="section === 'questionnaire'"
                        :questionnaire="application.questionnaire"
                    />

                    <!-- Tab 3: Profile, CV & References -->
                    <div v-else class="space-y-6 print:hidden">
                        <CandidateProfileDetails :candidate="application.candidate" />

                        <!-- Surat Lamaran (Teks & File Unggahan) -->
                        <div v-if="application.cover_letter || application.has_cover_letter_file" class="space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="flex items-center gap-1.5 font-semibold text-zinc-900 dark:text-zinc-100">
                                    <FileText class="h-3.5 w-3.5 text-brand-fg" /> Surat Lamaran
                                </h3>
                                <div v-if="application.has_cover_letter_file" class="flex items-center gap-3">
                                    <a
                                        v-if="application.cover_letter_url"
                                        :href="application.cover_letter_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 font-medium text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white"
                                    >
                                        <ExternalLink class="h-3.5 w-3.5" /> Buka Tab Baru
                                    </a>
                                    <a
                                        v-if="application.download_cover_letter_url"
                                        :href="application.download_cover_letter_url"
                                        class="font-medium text-brand-fg hover:underline"
                                    >
                                        Unduh File →
                                    </a>
                                </div>
                            </div>

                            <p v-if="application.cover_letter" class="whitespace-pre-line leading-relaxed text-zinc-600 dark:text-zinc-300">
                                {{ application.cover_letter }}
                            </p>

                            <template v-if="application.has_cover_letter_file">
                                <iframe
                                    v-if="application.cover_letter_is_pdf && application.cover_letter_url"
                                    :src="application.cover_letter_url"
                                    class="h-[380px] w-full rounded-md border border-zinc-200 dark:border-zinc-800"
                                />
                                <div v-else class="flex items-center justify-between rounded-md border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 dark:border-zinc-800 dark:bg-zinc-900">
                                    <span class="truncate font-medium text-zinc-700 dark:text-zinc-300">{{ application.cover_letter_filename }}</span>
                                    <a
                                        v-if="application.download_cover_letter_url"
                                        :href="application.download_cover_letter_url"
                                        class="ml-3 shrink-0 font-medium text-brand-fg hover:underline"
                                    >
                                        Unduh Dokumen
                                    </a>
                                </div>
                            </template>
                        </div>

                        <!-- Referensi Kerja -->
                        <div class="border-t border-zinc-200 pt-4 dark:border-zinc-800">
                            <h3 class="mb-2.5 flex items-center gap-1.5 font-semibold text-zinc-900 dark:text-zinc-100">
                                <Users class="h-3.5 w-3.5 text-brand-fg" /> Referensi Kerja
                            </h3>
                            <div
                                v-if="application.references?.length"
                                class="divide-y divide-zinc-200 rounded-md border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-800"
                            >
                                <div v-for="refItem in application.references" :key="refItem.id" class="flex flex-col justify-between gap-2.5 p-3.5 sm:flex-row sm:items-center">
                                    <div class="space-y-0.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="font-semibold text-zinc-900 dark:text-zinc-100">{{ refItem.full_name }}</p>
                                            <span class="rounded border border-brand/30 bg-brand/10 px-1.5 py-0.5 text-[10px] font-semibold text-brand-fg">
                                                {{ refItem.type }}
                                            </span>
                                        </div>
                                        <p class="text-zinc-500">{{ refItem.relationship }}</p>
                                        <p class="text-[11px] text-zinc-500">
                                            WA: <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ refItem.whatsapp_number }}</span>
                                            · Email: <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ refItem.email }}</span>
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a
                                            v-if="refItem.whatsapp_url"
                                            :href="refItem.whatsapp_url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex h-7 items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-2.5 text-[11px] font-medium text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300"
                                        >
                                            <MessageCircle class="h-3.5 w-3.5" /> WhatsApp
                                        </a>
                                        <a
                                            v-if="refItem.email && refItem.email !== '-'"
                                            :href="`mailto:${refItem.email}`"
                                            class="inline-flex h-7 items-center gap-1 rounded-md border border-zinc-200 bg-white px-2.5 text-[11px] font-medium text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                                        >
                                            <Mail class="h-3.5 w-3.5" /> Email
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <p v-else class="rounded-md border border-dashed border-zinc-300 bg-zinc-50/70 p-4 text-center text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900/40">
                                Belum ada data referensi kerja yang tercatat pada lamaran ini.
                            </p>
                        </div>

                        <!-- Pratinjau Dokumen CV -->
                        <div v-if="application.cv_url" class="border-t border-zinc-200 pt-4 dark:border-zinc-800">
                            <div class="mb-2 flex items-center justify-between">
                                <h3 class="font-semibold text-zinc-900 dark:text-zinc-100">Pratinjau Dokumen CV</h3>
                                <a :href="application.download_cv_url" class="font-medium text-brand-fg hover:underline">Unduh CV →</a>
                            </div>
                            <iframe
                                v-if="application.cv_is_pdf"
                                :src="application.cv_url"
                                class="h-[480px] w-full rounded-md border border-zinc-200 dark:border-zinc-800"
                            />
                            <div v-else class="flex items-center justify-between rounded-md border border-zinc-200 bg-zinc-50 px-3.5 py-3 dark:border-zinc-800 dark:bg-zinc-900">
                                <span class="truncate font-medium text-zinc-700 dark:text-zinc-300">{{ application.cv_filename }}</span>
                                <a :href="application.download_cv_url" class="ml-3 shrink-0 font-medium text-brand-fg hover:underline">
                                    Unduh Dokumen
                                </a>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </WorkspaceLayout>
</template>
