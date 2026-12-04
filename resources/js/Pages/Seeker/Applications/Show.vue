<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, CheckCircle2, ChevronDown, ChevronUp, Clock, ExternalLink, FileText, Lock } from 'lucide-vue-next';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';
import ApplicationQuestionnaireView from '@/Components/ApplicationQuestionnaireView.vue';

defineProps({
    application: { type: Object, required: true },
});

const showQuestionnaire = ref(true);
</script>

<template>
    <Head :title="`Detail Lamaran ${application.code}`" />
    <SeekerLayout>
        <div class="mx-auto max-w-4xl space-y-6 text-xs">
            <div class="flex items-center justify-between">
                <Link href="/seeker/applications" class="inline-flex items-center gap-1.5 font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
                    <ArrowLeft class="h-3.5 w-3.5" /> Kembali ke Lamaran Saya
                </Link>
                <span class="font-mono text-zinc-500">#{{ application.code }}</span>
            </div>

            <!-- Job Header Card -->
            <div class="rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ application.job_title }}</h1>
                        <p class="mt-1 text-zinc-500">{{ application.company_name }} · {{ application.location_name }} · Dikirim {{ application.created_formatted }}</p>
                    </div>
                    <span class="rounded border border-brand/30 bg-brand/10 px-3 py-1 text-xs font-semibold text-brand-fg">
                        {{ application.status_label }}
                    </span>
                </div>

                <div v-if="application.notes" class="mt-4 rounded-md border border-zinc-200 bg-zinc-50 p-3.5 dark:border-zinc-800 dark:bg-zinc-900">
                    <p class="font-semibold text-zinc-900 dark:text-zinc-100">Catatan dari Tim HR</p>
                    <p class="mt-1 leading-relaxed text-zinc-600 dark:text-zinc-300">{{ application.notes }}</p>
                </div>

                <!-- Submitted Documents -->
                <div v-if="application.cv_url || application.cover_letter_url" class="mt-4 flex flex-wrap gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    <a
                        v-if="application.cv_url"
                        :href="application.cv_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 rounded-md border border-zinc-200 bg-zinc-50 px-3 py-1.5 font-medium text-zinc-700 hover:bg-zinc-100 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                    >
                        <FileText class="h-3.5 w-3.5 text-brand-fg" />
                        <span>CV Terlampir</span>
                        <ExternalLink class="h-3 w-3 text-zinc-400" />
                    </a>
                    <a
                        v-if="application.cover_letter_url"
                        :href="application.cover_letter_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 rounded-md border border-zinc-200 bg-zinc-50 px-3 py-1.5 font-medium text-zinc-700 hover:bg-zinc-100 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                    >
                        <FileText class="h-3.5 w-3.5 text-brand-fg" />
                        <span>Surat Lamaran Terlampir</span>
                        <ExternalLink class="h-3 w-3 text-zinc-400" />
                    </a>
                </div>
            </div>

            <!-- Assessment Center (4 Psychological Tests) -->
            <section v-if="application.show_assessments" class="space-y-3 rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Pusat Tes Psikotes (Assessment Center)</h2>
                        <p class="mt-0.5 text-zinc-500">Kerjakan seluruh modul berikut pada tempat tenang dan koneksi internet stabil.</p>
                    </div>
                    <span
                        v-if="application.test_expires_formatted"
                        class="inline-flex items-center gap-1 rounded border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-[11px] text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300"
                    >
                        <Clock class="h-3 w-3" /> Batas: {{ application.test_expires_formatted }}
                    </span>
                </div>

                <div
                    v-if="application.blocked_reason && application.status !== 'test_completed'"
                    class="flex items-start gap-2 rounded-md border border-rose-200 bg-rose-50 p-3 text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-200"
                >
                    <Lock class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ application.blocked_reason }}</span>
                </div>

                <div class="grid grid-cols-1 gap-3 pt-2 sm:grid-cols-2">
                    <div
                        v-for="test in application.assessments"
                        :key="test.key"
                        class="flex flex-col justify-between gap-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-800"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ test.name }}</p>
                                <span
                                    v-if="test.completed"
                                    class="inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300"
                                >
                                    <CheckCircle2 class="h-3 w-3" /> Selesai
                                </span>
                                <span
                                    v-else-if="test.can_start !== false"
                                    class="rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-300"
                                >
                                    Menunggu
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 rounded border border-zinc-200 bg-zinc-50 px-2 py-0.5 text-[11px] font-medium text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900"
                                >
                                    <Lock class="h-3 w-3" /> Terkunci
                                </span>
                            </div>
                            <p class="mt-1 text-zinc-500">{{ test.desc }}</p>
                        </div>

                        <Link
                            v-if="!test.completed && test.can_start !== false"
                            :href="test.url"
                            class="inline-flex h-8 items-center justify-center gap-1.5 rounded-md bg-brand px-3 font-medium text-white transition hover:bg-brand-hover"
                        >
                            <span>Mulai Tes</span>
                            <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Riwayat Kuesioner Lamaran -->
            <section class="space-y-4 rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Riwayat Kuesioner Lamaran</h2>
                        <p class="mt-0.5 text-zinc-500">Salinan jawaban kuesioner yang Anda kirimkan saat melamar posisi ini.</p>
                    </div>
                    <button
                        type="button"
                        @click="showQuestionnaire = !showQuestionnaire"
                        class="inline-flex h-8 items-center gap-1 rounded-md border border-zinc-200 px-3 font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-900"
                    >
                        <span>{{ showQuestionnaire ? 'Sembunyikan' : 'Tampilkan' }}</span>
                        <ChevronUp v-if="showQuestionnaire" class="h-3.5 w-3.5" />
                        <ChevronDown v-else class="h-3.5 w-3.5" />
                    </button>
                </div>

                <ApplicationQuestionnaireView
                    v-show="showQuestionnaire"
                    :questionnaire="application.questionnaire"
                    empty-message="Tidak ada riwayat kuesioner yang tersimpan pada lamaran ini."
                />
            </section>

            <!-- References -->
            <section v-if="application.references?.length" class="space-y-3 rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Referensi Kerja Terlampir</h2>
                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    <div v-for="r in application.references" :key="r.id" class="py-2.5 first:pt-0 last:pb-0">
                        <p class="font-semibold text-zinc-900 dark:text-zinc-100">
                            {{ r.full_name }}
                            <span class="font-normal text-zinc-500">({{ r.type }} · {{ r.relationship }})</span>
                        </p>
                        <p class="text-zinc-500">{{ r.whatsapp_number }} · {{ r.email }}</p>
                    </div>
                </div>
            </section>
        </div>
    </SeekerLayout>
</template>
