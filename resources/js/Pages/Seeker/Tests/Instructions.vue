<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    Clock,
    ListChecks,
    CheckSquare,
    CheckCircle2,
    Lock,
} from 'lucide-vue-next';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';
import TestPrepStepper from '@/Components/Tests/TestPrepStepper.vue';
import ResumeTestBanner from '@/Components/Tests/ResumeTestBanner.vue';
import PracticeDisc from '@/Components/Tests/PracticeDisc.vue';
import PracticeBinaryChoice from '@/Components/Tests/PracticeBinaryChoice.vue';

const props = defineProps({
    testType: { type: String, required: true }, // disc | msdt | papi
    moduleLabel: { type: String, required: true },
    title: { type: String, required: true },
    subtitle: { type: String, required: true },
    durationLabel: { type: String, required: true },
    questionCountLabel: { type: String, required: true },
    formatLabel: { type: String, required: true },
    rules: { type: Array, required: true },
    application: { type: Object, required: true },
    isInProgress: { type: Boolean, default: false },
    remainingSeconds: { type: Number, default: null },
    startUrl: { type: String, required: true },
    backUrl: { type: String, required: true },
});

const currentStep = ref(1); // 1: Panduan, 2: Latihan Wajib, 3: Siap Mulai
const practiceCompleted = ref(false);

const canProceedToStart = computed(() => practiceCompleted.value || props.isInProgress);

const shortTestName = computed(() => {
    if (props.testType === 'disc') return 'Tes D.I.S.C.';
    if (props.testType === 'msdt') return 'Tes MSDT';
    return 'Tes PAPI Kostick';
});

function handlePracticeCompleted() {
    practiceCompleted.value = true;
}

function goToStep(step) {
    if (step === 3 && !canProceedToStart.value) return;
    currentStep.value = step;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<template>
    <Head :title="title" />
    <SeekerLayout>
        <div class="mx-auto max-w-4xl space-y-5 text-xs">
            <div class="flex items-center justify-between">
                <Link :href="backUrl" class="inline-flex items-center gap-1.5 font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
                    <ArrowLeft class="h-3.5 w-3.5" /> Kembali ke Assessment Center
                </Link>
                <span class="font-mono text-zinc-500">{{ moduleLabel }}</span>
            </div>

            <!-- Resume Banner jika tes sudah pernah dimulai -->
            <ResumeTestBanner
                v-if="isInProgress"
                :start-url="startUrl"
                :remaining-seconds="remainingSeconds"
                :test-label="shortTestName"
            />

            <div class="rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <!-- Header -->
                <div class="border-b border-zinc-200 pb-4 dark:border-zinc-800">
                    <span class="inline-flex items-center rounded border border-brand/30 bg-brand/10 px-2 py-0.5 text-[11px] font-semibold text-brand-fg">
                        {{ subtitle }}
                    </span>
                    <h1 class="mt-2 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ title }}</h1>
                    <p class="mt-1 text-zinc-500">
                        {{ application.is_internal_assessment ? 'Sesi Asesmen:' : 'Posisi dilamar:' }}
                        <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ application.job_title }}</span>
                    </p>
                </div>

                <!-- 3-Step Progress Stepper -->
                <TestPrepStepper
                    :current-step="currentStep"
                    :practice-completed="practiceCompleted"
                    :is-in-progress="isInProgress"
                    @select="goToStep"
                />

                <!-- STEP 1: PANDUAN & ATURAN -->
                <div v-show="currentStep === 1" class="mt-6 space-y-6">
                    <!-- Specs -->
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="flex items-center gap-1.5 text-[11px] font-medium text-zinc-500">
                                <Clock class="h-3.5 w-3.5 text-brand-fg" /> Durasi
                            </div>
                            <p class="mt-1 text-base font-semibold tabular-nums text-zinc-950 dark:text-white">{{ durationLabel }}</p>
                        </div>
                        <div class="rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="flex items-center gap-1.5 text-[11px] font-medium text-zinc-500">
                                <ListChecks class="h-3.5 w-3.5 text-brand-fg" /> Jumlah Soal
                            </div>
                            <p class="mt-1 text-base font-semibold tabular-nums text-zinc-950 dark:text-white">{{ questionCountLabel }}</p>
                        </div>
                        <div class="rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="flex items-center gap-1.5 text-[11px] font-medium text-zinc-500">
                                <CheckSquare class="h-3.5 w-3.5 text-brand-fg" /> Format
                            </div>
                            <p class="mt-1 text-base font-semibold tabular-nums text-zinc-950 dark:text-white">{{ formatLabel }}</p>
                        </div>
                    </div>

                    <!-- Instructions -->
                    <div class="space-y-3">
                        <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Petunjuk Pengerjaan</h2>
                        <ol class="space-y-2.5 text-zinc-600 dark:text-zinc-300">
                            <li v-for="(rule, idx) in rules" :key="idx" class="flex gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded bg-brand/10 font-mono text-[11px] font-bold text-brand-fg">
                                    {{ idx + 1 }}
                                </span>
                                <span class="leading-relaxed">{{ rule }}</span>
                            </li>
                        </ol>
                    </div>

                    <!-- DISC Visual Legend / Note -->
                    <div v-if="testType === 'disc'" class="rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Ringkasan Simbol P &amp; K</p>
                        <div class="mt-2.5 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div class="flex items-start gap-2.5 rounded-md border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-950">
                                <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand font-mono text-[10px] font-bold text-white">P</span>
                                <div>
                                    <p class="font-semibold text-zinc-900 dark:text-zinc-100">Paling Menggambarkan</p>
                                    <p class="mt-0.5 text-[11px] text-zinc-500">Pilih 1 pernyataan yang paling sesuai dengan diri Anda.</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5 rounded-md border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-950">
                                <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-rose-600 font-mono text-[10px] font-bold text-white">K</span>
                                <div>
                                    <p class="font-semibold text-zinc-900 dark:text-zinc-100">Kurang Menggambarkan</p>
                                    <p class="mt-0.5 text-[11px] text-zinc-500">Pilih 1 pernyataan berbeda yang paling kurang sesuai dengan Anda.</p>
                                </div>
                            </div>
                        </div>
                        <p class="mt-2.5 text-[11px] text-zinc-500">
                            Pada langkah berikutnya, Anda akan mencoba <strong>2 contoh soal latihan</strong> terlebih dahulu agar benar-benar paham sebelum timer 15 menit dimulai.
                        </p>
                    </div>

                    <!-- Binary Choice Note (MSDT / PAPI) -->
                    <div v-else class="rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Catatan Penting</p>
                        <p class="mt-1 leading-relaxed text-zinc-600 dark:text-zinc-300">
                            Tidak ada jawaban benar atau salah. Jawaban Anda akan tersimpan otomatis ke server secara berkala saat mengerjakan. Pada langkah berikutnya, Anda akan mencoba <strong>2 contoh soal latihan</strong> terlebih dahulu sebelum waktu resmi ({{ durationLabel }}) mulai berjalan.
                        </p>
                    </div>

                    <!-- Step 1 Actions -->
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 pt-5 dark:border-zinc-800">
                        <Link :href="backUrl" class="inline-flex h-9 items-center rounded-md border border-zinc-300 px-4 font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-900">
                            Kembali
                        </Link>
                        <button
                            type="button"
                            @click="goToStep(2)"
                            class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-5 font-semibold text-white transition hover:bg-brand-hover"
                        >
                            <span>Lanjut ke Sesi Latihan</span>
                            <ArrowRight class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <!-- STEP 2: SESI LATIHAN INTERAKTIF -->
                <div v-show="currentStep === 2" class="mt-6 space-y-6">
                    <PracticeDisc
                        v-if="testType === 'disc'"
                        @completed="handlePracticeCompleted"
                    />
                    <PracticeBinaryChoice
                        v-else
                        :test-type="testType"
                        @completed="handlePracticeCompleted"
                    />

                    <!-- Step 2 Actions -->
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 pt-5 dark:border-zinc-800">
                        <button
                            type="button"
                            @click="goToStep(1)"
                            class="inline-flex h-9 items-center gap-1.5 rounded-md border border-zinc-300 px-4 font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-900"
                        >
                            <ArrowLeft class="h-3.5 w-3.5" />
                            <span>Kembali ke Panduan</span>
                        </button>

                        <div class="flex flex-wrap items-center gap-3">
                            <span
                                v-if="!canProceedToStart"
                                class="inline-flex items-center gap-1.5 text-[11px] font-medium text-amber-700 dark:text-amber-300"
                            >
                                <Lock class="h-3.5 w-3.5" />
                                <span>Lengkapi kedua contoh soal latihan terlebih dahulu</span>
                            </span>
                            <button
                                type="button"
                                :disabled="!canProceedToStart"
                                @click="goToStep(3)"
                                class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-5 font-semibold text-white transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <span>Lanjut ke Konfirmasi</span>
                                <ArrowRight class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- STEP 3: KONFIRMASI KESIAPAN & MULAI TES -->
                <div v-show="currentStep === 3" class="mt-6 space-y-5">
                    <div
                        v-if="practiceCompleted"
                        class="flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50/80 p-4 text-emerald-900 dark:border-emerald-900/70 dark:bg-emerald-950/35 dark:text-emerald-200"
                    >
                        <CheckCircle2 class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <div>
                            <p class="text-sm font-semibold">Sesi Latihan Selesai — Anda Siap Memulai!</p>
                            <p class="mt-0.5 leading-relaxed opacity-90">
                                Anda telah menyelesaikan contoh latihan {{ shortTestName }}. Jawaban latihan tidak disimpan dan tidak memengaruhi hasil asesmen Anda.
                            </p>
                        </div>
                    </div>

                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">
                            Checklist Sebelum Memulai Tes Sebenarnya
                        </h2>
                        <ul class="mt-3 space-y-2 text-zinc-600 dark:text-zinc-300">
                            <li class="flex items-start gap-2">
                                <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-brand-fg" />
                                <span>Tes terdiri dari <strong>{{ questionCountLabel }}</strong> dengan batas waktu <strong>{{ durationLabel }}</strong>. Waktu langsung berjalan begitu Anda menekan tombol mulai.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-brand-fg" />
                                <span>Jawab secara spontan dan jujur sesuai kondisi Anda—tidak ada jawaban benar atau salah.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-brand-fg" />
                                <span>Jawaban tersimpan otomatis secara berkala ke server. Pastikan seluruh nomor terisi sebelum waktu berakhir.</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Step 3 Actions -->
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 pt-5 dark:border-zinc-800">
                        <button
                            type="button"
                            @click="goToStep(2)"
                            class="inline-flex h-9 items-center gap-1.5 rounded-md border border-zinc-300 px-4 font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-900"
                        >
                            <ArrowLeft class="h-3.5 w-3.5" />
                            <span>Kembali ke Latihan</span>
                        </button>
                        <Link
                            :href="startUrl"
                            class="inline-flex h-10 items-center gap-2 rounded-md bg-brand px-6 font-semibold text-white transition hover:bg-brand-hover"
                        >
                            <span>{{ isInProgress ? `Lanjutkan ${shortTestName}` : `Mulai ${shortTestName} Sebenarnya` }}</span>
                            <ArrowRight class="h-4 w-4" />
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </SeekerLayout>
</template>
