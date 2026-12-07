<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    ShieldAlert,
    Clock,
    Layers,
    ArrowUp,
    CheckCircle2,
    Lock,
} from 'lucide-vue-next';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';
import TestPrepStepper from '@/Components/Tests/TestPrepStepper.vue';
import ResumeTestBanner from '@/Components/Tests/ResumeTestBanner.vue';
import PracticeKraepelin from '@/Components/Tests/PracticeKraepelin.vue';

const props = defineProps({
    application: { type: Object, required: true },
    isInProgress: { type: Boolean, default: false },
    startUrl: { type: String, required: true },
    backUrl: { type: String, required: true },
});

const currentStep = ref(1); // 1: Panduan, 2: Latihan Wajib, 3: Siap Mulai
const practiceCompleted = ref(false);
const practiceSummary = ref(null);

const canProceedToStart = computed(() => practiceCompleted.value || props.isInProgress);

function handlePracticeCompleted(summary) {
    practiceCompleted.value = true;
    practiceSummary.value = summary;
}

function goToStep(step) {
    if (step === 3 && !canProceedToStart.value) return;
    currentStep.value = step;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<template>
    <Head title="Petunjuk & Latihan Tes Kraepelin" />
    <SeekerLayout>
        <div class="mx-auto max-w-4xl space-y-5 text-xs">
            <div class="flex items-center justify-between">
                <Link :href="backUrl" class="inline-flex items-center gap-1.5 font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
                    <ArrowLeft class="h-3.5 w-3.5" /> Kembali ke Assessment Center
                </Link>
                <span class="font-mono text-zinc-500">Modul 1 · Kraepelin</span>
            </div>

            <!-- Resume Banner jika tes sudah pernah dimulai -->
            <ResumeTestBanner
                v-if="isInProgress"
                :start-url="startUrl"
                test-label="Tes Kraepelin"
            />

            <div class="rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <!-- Header -->
                <div class="border-b border-zinc-200 pb-4 dark:border-zinc-800">
                    <span class="inline-flex items-center rounded border border-brand/30 bg-brand/10 px-2 py-0.5 text-[11px] font-semibold text-brand-fg">
                        Tes Kecepatan &amp; Ketelitian Kerja
                    </span>
                    <h1 class="mt-2 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                        Petunjuk &amp; Latihan Tes Kraepelin
                    </h1>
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
                    <!-- Key Specs -->
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="flex items-center gap-1.5 text-[11px] font-medium text-zinc-500">
                                <Layers class="h-3.5 w-3.5 text-brand-fg" /> Jumlah Kolom
                            </div>
                            <p class="mt-1 text-base font-semibold tabular-nums text-zinc-950 dark:text-white">50 Kolom</p>
                        </div>
                        <div class="rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="flex items-center gap-1.5 text-[11px] font-medium text-zinc-500">
                                <Clock class="h-3.5 w-3.5 text-brand-fg" /> Waktu / Kolom
                            </div>
                            <p class="mt-1 text-base font-semibold tabular-nums text-zinc-950 dark:text-white">30 Detik</p>
                        </div>
                        <div class="rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="flex items-center gap-1.5 text-[11px] font-medium text-zinc-500">
                                <ArrowUp class="h-3.5 w-3.5 text-brand-fg" /> Arah Pengerjaan
                            </div>
                            <p class="mt-1 text-base font-semibold tabular-nums text-zinc-950 dark:text-white">Bawah ke Atas</p>
                        </div>
                    </div>

                    <!-- Rules -->
                    <div class="space-y-3">
                        <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Cara Mengerjakan</h2>
                        <ol class="space-y-2.5 text-zinc-600 dark:text-zinc-300">
                            <li class="flex gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded bg-brand/10 font-mono text-[11px] font-bold text-brand-fg">1</span>
                                <span class="leading-relaxed">Jumlahkan dua angka yang berdekatan dimulai dari <strong>paling bawah ke atas</strong>.</span>
                            </li>
                            <li class="flex gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded bg-brand/10 font-mono text-[11px] font-bold text-brand-fg">2</span>
                                <span class="leading-relaxed">Jika hasil penjumlahan terdiri dari dua digit (contoh: <code class="rounded bg-zinc-100 px-1 py-0.5 font-mono dark:bg-zinc-800">8 + 7 = 15</code>), ketik <strong>digit satuannya saja</strong> (<code class="rounded bg-zinc-100 px-1 py-0.5 font-mono dark:bg-zinc-800">5</code>).</span>
                            </li>
                            <li class="flex gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded bg-brand/10 font-mono text-[11px] font-bold text-brand-fg">3</span>
                                <span class="leading-relaxed">Setelah mengetik satu angka, kursor akan <strong>otomatis berpindah ke kotak di atasnya</strong>. Tekan <kbd class="rounded border border-zinc-300 px-1 py-0.5 font-mono text-[10px] dark:border-zinc-700">Backspace</kbd> untuk kembali ke bawah.</span>
                            </li>
                            <li class="flex gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded bg-brand/10 font-mono text-[11px] font-bold text-brand-fg">4</span>
                                <span class="leading-relaxed">Setiap 30 detik kolom aktif otomatis berpindah ke kanan. Tidak perlu menyelesaikan satu kolom penuh—utamakan <strong>kecepatan stabil dan ketelitian</strong>.</span>
                            </li>
                        </ol>
                    </div>

                    <!-- Anti-Cheat Notice -->
                    <div class="flex items-start gap-2.5 rounded-md border border-amber-200 bg-amber-50 p-3.5 text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200">
                        <ShieldAlert class="mt-0.5 h-4 w-4 shrink-0" />
                        <div class="space-y-0.5">
                            <p class="font-semibold">Perhatian Sistem Pengawasan</p>
                            <p class="leading-relaxed opacity-90">
                                Jangan berpindah tab browser atau menutup jendela selama tes berlangsung. Sistem akan mencatat peringatan otomatis; jika terjadi 3 kali perpindahan layar, tes akan dikirim otomatis.
                            </p>
                        </div>
                    </div>

                    <!-- Step 1 Actions -->
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 pt-5 dark:border-zinc-800">
                        <Link :href="backUrl" class="inline-flex h-9 items-center rounded-md border border-zinc-300 px-4 font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-900">
                            Nanti Saja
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
                    <PracticeKraepelin
                        :active="currentStep === 2"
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
                                <span>Selesaikan simulasi latihan terlebih dahulu</span>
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
                                <template v-if="practiceSummary">
                                    Pada latihan Anda menjawab benar <strong>{{ practiceSummary.correct }}</strong> dari <strong>{{ practiceSummary.answered }}</strong> kotak terisi (akurasi <strong>{{ practiceSummary.accuracy }}%</strong>).
                                </template>
                                Hasil latihan ini tidak disimpan atau memengaruhi nilai asesmen Anda.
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
                                <span>Tes terdiri dari <strong>50 kolom × 30 detik</strong> (±25 menit). Begitu tombol di bawah diklik, timer kolom 1 <strong>langsung berjalan</strong>.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-brand-fg" />
                                <span>Pastikan berada di ruangan yang tenang, baterai perangkat cukup, dan koneksi internet stabil.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-brand-fg" />
                                <span>Tetap berada di tab ini hingga seluruh kolom selesai agar tidak memicu peringatan pengawasan layar.</span>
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
                            <span>{{ isInProgress ? 'Lanjutkan Tes Kraepelin' : 'Mulai Tes Kraepelin Sebenarnya' }}</span>
                            <ArrowRight class="h-4 w-4" />
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </SeekerLayout>
</template>
