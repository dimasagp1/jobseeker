<script setup>
import { reactive, computed, watch } from 'vue';
import { CheckCircle2, Info, RotateCcw } from 'lucide-vue-next';

const emit = defineEmits(['completed']);

// 2 contoh latihan generik (terpisah sepenuhnya dari 24 soal asli DISC di bank soal)
const PRACTICE_QUESTIONS = [
    {
        number: 1,
        options: [
            'Bersemangat saat memulai proyek baru',
            'Cermat memeriksa detail sebelum mengumpulkan tugas',
            'Sabar mendampingi rekan yang membutuhkan bantuan',
            'Tegas menentukan prioritas saat tenggat waktu ketat',
        ],
    },
    {
        number: 2,
        options: [
            'Nyaman berbicara di depan banyak orang',
            'Menyukai jadwal kerja yang terstruktur dan jelas',
            'Menjaga suasana kerja tetap harmonis dan tenang',
            'Tertantang mengambil keputusan cepat di situasi sulit',
        ],
    },
];

const answers = reactive({
    1: { p: null, k: null },
    2: { p: null, k: null },
});

const collisionHints = reactive({
    1: '',
    2: '',
});

const completedCount = computed(() =>
    PRACTICE_QUESTIONS.filter(
        (q) =>
            answers[q.number]?.p &&
            answers[q.number]?.k &&
            answers[q.number].p !== answers[q.number].k
    ).length
);

const isAllCompleted = computed(() => completedCount.value === PRACTICE_QUESTIONS.length);

function selectChoice(qNum, type, optionIndex) {
    collisionHints[qNum] = '';

    if (type === 'p') {
        answers[qNum].p = optionIndex;
        if (answers[qNum].k === optionIndex) {
            answers[qNum].k = null;
            collisionHints[qNum] =
                'Pilihan K dikosongkan otomatis karena P (Paling) dan K (Kurang) tidak boleh pada pernyataan yang sama.';
        }
    } else {
        answers[qNum].k = optionIndex;
        if (answers[qNum].p === optionIndex) {
            answers[qNum].p = null;
            collisionHints[qNum] =
                'Pilihan P dikosongkan otomatis karena P (Paling) dan K (Kurang) tidak boleh pada pernyataan yang sama.';
        }
    }
}

function getCardStatusText(qNum) {
    const row = answers[qNum];
    if (row.p && row.k) return 'Lengkap';
    if (row.p && !row.k) return 'Pilih 1 K (Kurang)';
    if (!row.p && row.k) return 'Pilih 1 P (Paling)';
    return 'Pilih 1 P & 1 K';
}

function resetPractice() {
    PRACTICE_QUESTIONS.forEach((q) => {
        answers[q.number].p = null;
        answers[q.number].k = null;
        collisionHints[q.number] = '';
    });
}

watch(isAllCompleted, (done) => {
    if (done) {
        emit('completed', { completedQuestions: PRACTICE_QUESTIONS.length });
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
                        Latihan Pengisian D.I.S.C. ({{ completedCount }}/{{ PRACTICE_QUESTIONS.length }} selesai)
                    </span>
                </div>
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400">
                    Hasil latihan <strong>tidak dinilai</strong>. Pilih <strong>1 P (Paling menggambarkan)</strong> dan <strong>1 K (Kurang menggambarkan)</strong> pada pernyataan berbeda di kedua contoh berikut.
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

        <!-- 2 Practice DISC Cards -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <article
                v-for="q in PRACTICE_QUESTIONS"
                :key="q.number"
                class="rounded-lg border bg-white p-4 transition dark:bg-zinc-950"
                :class="
                    answers[q.number].p && answers[q.number].k
                        ? 'border-emerald-400/70 dark:border-emerald-800'
                        : 'border-zinc-200 dark:border-zinc-800'
                "
            >
                <div class="mb-3 flex items-center justify-between border-b border-zinc-100 pb-2.5 dark:border-zinc-800/80">
                    <div class="flex items-center gap-2">
                        <span class="flex h-6 w-6 items-center justify-center rounded bg-brand font-mono text-[11px] font-bold text-white">
                            {{ q.number }}
                        </span>
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">
                            Contoh Kelompok {{ q.number }}
                        </span>
                    </div>

                    <span
                        class="inline-flex items-center gap-1 rounded px-2 py-0.5 text-[10px] font-semibold"
                        :class="
                            answers[q.number].p && answers[q.number].k
                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                : 'bg-zinc-100 text-zinc-600 dark:bg-zinc-900 dark:text-zinc-400'
                        "
                    >
                        <CheckCircle2 v-if="answers[q.number].p && answers[q.number].k" class="h-3 w-3" />
                        <span>{{ getCardStatusText(q.number) }}</span>
                    </span>
                </div>

                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="text-[10px] font-semibold uppercase tracking-wider text-zinc-400">
                            <th class="w-10 pb-2 text-center">P</th>
                            <th class="w-10 pb-2 text-center">K</th>
                            <th class="pb-2 pl-2">Pernyataan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-900">
                        <tr v-for="(optText, idx) in q.options" :key="idx">
                            <td class="py-2 text-center">
                                <button
                                    type="button"
                                    @click="selectChoice(q.number, 'p', idx + 1)"
                                    :aria-label="`Latihan ${q.number} Paling baris ${idx + 1}`"
                                    class="inline-flex h-5 w-5 items-center justify-center rounded-full border transition"
                                    :class="
                                        answers[q.number].p === idx + 1
                                            ? 'border-brand bg-brand text-white'
                                            : 'border-zinc-300 bg-white hover:border-brand dark:border-zinc-700 dark:bg-zinc-900'
                                    "
                                >
                                    <span v-if="answers[q.number].p === idx + 1" class="h-1.5 w-1.5 rounded-full bg-white" />
                                </button>
                            </td>
                            <td class="py-2 text-center">
                                <button
                                    type="button"
                                    @click="selectChoice(q.number, 'k', idx + 1)"
                                    :aria-label="`Latihan ${q.number} Kurang baris ${idx + 1}`"
                                    class="inline-flex h-5 w-5 items-center justify-center rounded-full border transition"
                                    :class="
                                        answers[q.number].k === idx + 1
                                            ? 'border-rose-600 bg-rose-600 text-white'
                                            : 'border-zinc-300 bg-white hover:border-rose-500 dark:border-zinc-700 dark:bg-zinc-900'
                                    "
                                >
                                    <span v-if="answers[q.number].k === idx + 1" class="h-1.5 w-1.5 rounded-full bg-white" />
                                </button>
                            </td>
                            <td class="py-2 pl-2 leading-snug text-zinc-700 dark:text-zinc-200">{{ optText }}</td>
                        </tr>
                    </tbody>
                </table>

                <div
                    v-if="collisionHints[q.number]"
                    class="mt-3 flex items-start gap-1.5 rounded-md border border-amber-200 bg-amber-50 px-2.5 py-2 text-[11px] text-amber-800 dark:border-amber-900/70 dark:bg-amber-950/40 dark:text-amber-200"
                >
                    <Info class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                    <span>{{ collisionHints[q.number] }}</span>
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
                <p class="font-semibold">Latihan D.I.S.C. Selesai!</p>
                <p class="mt-0.5 leading-relaxed opacity-90">
                    Bagus! Anda sudah memahami cara mengisi 1 pilihan <strong>P (Paling)</strong> dan 1 pilihan <strong>K (Kurang)</strong> pada pernyataan yang berbeda. Silakan lanjut ke tahap konfirmasi.
                </p>
            </div>
        </div>
    </div>
</template>
