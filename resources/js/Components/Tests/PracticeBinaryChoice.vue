<script setup>
import { reactive, computed, watch } from 'vue';
import { CheckCircle2, Info, RotateCcw } from 'lucide-vue-next';

const props = defineProps({
    testType: { type: String, required: true }, // 'msdt' | 'papi'
});

const emit = defineEmits(['completed']);

// Contoh soal latihan terpisah dari bank soal asli MSDT (64 soal) & PAPI Kostick (90 soal)
const QUESTION_SETS = {
    msdt: [
        {
            number: 1,
            option_a:
                'Saat memulai proyek tim baru, saya menyusun target dan pembagian peran terlebih dahulu sebelum rapat dimulai.',
            option_b:
                'Saat memulai proyek tim baru, saya mengajak seluruh anggota berdiskusi bersama agar semua merasa dilibatkan.',
        },
        {
            number: 2,
            option_a:
                'Ketika terjadi keterlambatan jadwal kerja, saya langsung mengevaluasi tahapan proses untuk mempercepat penyelesaian.',
            option_b:
                'Ketika terjadi keterlambatan jadwal kerja, saya menanyakan kendala masing-masing anggota untuk mencari solusi bersama.',
        },
    ],
    papi: [
        {
            number: 1,
            option_a: 'Saya menyukai pekerjaan yang memiliki panduan langkah demi langkah yang jelas.',
            option_b: 'Saya menyukai pekerjaan yang memberi ruang untuk mencoba cara kerja baru.',
        },
        {
            number: 2,
            option_a: 'Saya lebih nyaman menyelesaikan target secara mandiri dengan fokus penuh.',
            option_b: 'Saya lebih bersemangat ketika berkolaborasi langsung dengan banyak rekan kerja.',
        },
    ],
};

const questions = computed(() => QUESTION_SETS[props.testType] ?? QUESTION_SETS.papi);
const testLabel = computed(() => (props.testType === 'msdt' ? 'MSDT' : 'PAPI Kostick'));

const answers = reactive({
    1: null,
    2: null,
});

const completedCount = computed(
    () => questions.value.filter((q) => answers[q.number] === 'a' || answers[q.number] === 'b').length
);

const isAllCompleted = computed(() => completedCount.value === questions.value.length);

function selectOption(qNum, val) {
    answers[qNum] = val;
}

function resetPractice() {
    questions.value.forEach((q) => {
        answers[q.number] = null;
    });
}

watch(isAllCompleted, (done) => {
    if (done) {
        emit('completed', { completedQuestions: questions.value.length });
    }
});
</script>

<template>
    <div class="space-y-4">
        <!-- Practice Mode Banner -->
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-brand/25 bg-brand/5 px-4 py-3">
            <div class="space-y-0.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded bg-brand px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                        Mode Latihan
                    </span>
                    <span class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">
                        Latihan Pilihan A / B {{ testLabel }} ({{ completedCount }}/{{ questions.length }} selesai)
                    </span>
                </div>
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400">
                    Hasil latihan <strong>tidak memengaruhi nilai</strong>. Pilih salah satu pernyataan (A atau B) yang paling mendekati kebiasaan kerja Anda pada kedua contoh di bawah.
                </p>
            </div>

            <button
                type="button"
                @click="resetPractice"
                class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-md border border-zinc-300 bg-white px-3 text-[11px] font-semibold text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
            >
                <RotateCcw class="h-3.5 w-3.5" />
                <span>Ulangi Latihan</span>
            </button>
        </div>

        <!-- Forced-choice Tip -->
        <div class="flex items-start gap-2 rounded-md border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-[11px] text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300">
            <Info class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-fg" />
            <span>
                Pada format <strong>forced-choice</strong>, Anda tetap wajib memilih 1 opsi (A atau B) meski keduanya terasa sama-sama sesuai atau kurang sesuai. Tidak ada jawaban benar atau salah.
            </span>
        </div>

        <!-- 2 Practice Cards (matching BinaryChoiceTest.vue UI) -->
        <div class="space-y-3">
            <article
                v-for="q in questions"
                :key="q.number"
                class="rounded-lg border bg-white p-4 transition dark:bg-zinc-950"
                :class="
                    answers[q.number]
                        ? 'border-emerald-400/70 dark:border-emerald-800'
                        : 'border-zinc-200 dark:border-zinc-800'
                "
            >
                <div class="mb-3 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="flex h-6 min-w-[24px] items-center justify-center rounded bg-brand px-1.5 font-mono text-[11px] font-bold text-white">
                            {{ q.number }}
                        </span>
                        <span class="text-[11px] font-medium uppercase tracking-wider text-zinc-500">
                            Contoh Soal {{ q.number }} · Pilih salah satu
                        </span>
                    </div>
                    <span
                        v-if="answers[q.number]"
                        class="inline-flex items-center gap-1 rounded bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300"
                    >
                        <CheckCircle2 class="h-3 w-3" /> Terpilih ({{ answers[q.number].toUpperCase() }})
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <button
                        type="button"
                        @click="selectOption(q.number, 'a')"
                        class="flex items-start gap-2.5 rounded-md border p-3 text-left text-xs transition"
                        :class="
                            answers[q.number] === 'a'
                                ? 'border-brand bg-brand/10 font-medium text-zinc-950 dark:text-white'
                                : 'border-zinc-200 bg-zinc-50/70 text-zinc-700 hover:border-zinc-400 dark:border-zinc-800 dark:bg-zinc-900/60 dark:text-zinc-200'
                        "
                    >
                        <span
                            class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded font-mono text-[11px] font-bold"
                            :class="
                                answers[q.number] === 'a'
                                    ? 'bg-brand text-white'
                                    : 'border border-zinc-300 bg-white text-zinc-500 dark:border-zinc-700 dark:bg-zinc-950'
                            "
                        >
                            A
                        </span>
                        <span class="leading-relaxed">{{ q.option_a }}</span>
                    </button>

                    <button
                        type="button"
                        @click="selectOption(q.number, 'b')"
                        class="flex items-start gap-2.5 rounded-md border p-3 text-left text-xs transition"
                        :class="
                            answers[q.number] === 'b'
                                ? 'border-brand bg-brand/10 font-medium text-zinc-950 dark:text-white'
                                : 'border-zinc-200 bg-zinc-50/70 text-zinc-700 hover:border-zinc-400 dark:border-zinc-800 dark:bg-zinc-900/60 dark:text-zinc-200'
                        "
                    >
                        <span
                            class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded font-mono text-[11px] font-bold"
                            :class="
                                answers[q.number] === 'b'
                                    ? 'bg-brand text-white'
                                    : 'border border-zinc-300 bg-white text-zinc-500 dark:border-zinc-700 dark:bg-zinc-950'
                            "
                        >
                            B
                        </span>
                        <span class="leading-relaxed">{{ q.option_b }}</span>
                    </button>
                </div>
            </article>
        </div>

        <!-- Completion Feedback -->
        <div
            v-if="isAllCompleted"
            class="flex items-start gap-2.5 rounded-lg border border-emerald-200 bg-emerald-50/80 p-3.5 text-emerald-900 dark:border-emerald-900/70 dark:bg-emerald-950/35 dark:text-emerald-200"
        >
            <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
            <div>
                <p class="font-semibold">Latihan {{ testLabel }} Selesai!</p>
                <p class="mt-0.5 leading-relaxed opacity-90">
                    Anda sudah terbiasa dengan tampilan dan pola pilihan A / B. Silakan lanjut ke tahap konfirmasi untuk memulai tes sebenarnya.
                </p>
            </div>
        </div>
    </div>
</template>
