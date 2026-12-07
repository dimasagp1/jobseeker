<script setup>
import { ref, reactive, computed, nextTick, watch, onBeforeUnmount } from 'vue';
import {
    Play,
    RotateCcw,
    Clock,
    CheckCircle2,
    AlertCircle,
    Layers,
    Info,
} from 'lucide-vue-next';

const props = defineProps({
    active: { type: Boolean, default: true },
});

const emit = defineEmits(['completed']);

// 2 kolom latihan pendek (masing-masing 7 angka = 6 pasang penjumlahan, total 12 pasang)
// Sengaja memuat variasi hasil 1 digit, 2 digit, dan berakhiran 0 agar peserta paham semua kasus.
const PRACTICE_COLUMNS = [
    [5, 7, 9, 4, 8, 6, 3], // 5+7=12(2), 7+9=16(6), 9+4=13(3), 4+8=12(2), 8+6=14(4), 6+3=9(9)
    [6, 8, 5, 9, 7, 3, 8], // 6+8=14(4), 8+5=13(3), 5+9=14(4), 9+7=16(6), 7+3=10(0), 3+8=11(1)
];

const COLUMN_TIME_LIMIT = 20;
const MIN_CORRECT_TO_PASS = 4;

const phase = ref('ready'); // 'ready' | 'running' | 'finished'
const currentCol = ref(0);
const activeRow = ref(0);
const timeLeft = ref(COLUMN_TIME_LIMIT);
const answers = reactive({});
const columnNotice = ref('');
const hasPassedOnce = ref(false);
const isTransitioning = ref(false);

let timerId = null;
let transitionTimerId = null;

const totalPairs = computed(() =>
    PRACTICE_COLUMNS.reduce((acc, col) => acc + Math.max(0, col.length - 1), 0)
);

function getExpectedDigit(col, row) {
    const column = PRACTICE_COLUMNS[col];
    return String((column[row] + column[row + 1]) % 10);
}

function getPairHint(col, row) {
    const column = PRACTICE_COLUMNS[col];
    if (!column || row < 0 || row >= column.length - 1) return null;
    const a = column[row];
    const b = column[row + 1];
    const sum = a + b;
    const unit = sum % 10;
    return { a, b, sum, unit };
}

const activeHint = computed(() => {
    if (phase.value !== 'running') return null;
    return getPairHint(currentCol.value, activeRow.value);
});

const stats = computed(() => {
    let answered = 0;
    let correct = 0;
    let wrong = 0;

    PRACTICE_COLUMNS.forEach((col, colIdx) => {
        for (let r = 0; r < col.length - 1; r++) {
            const val = answers[`${colIdx}-${r}`];
            if (val !== undefined && val !== '') {
                answered++;
                if (val === getExpectedDigit(colIdx, r)) {
                    correct++;
                } else {
                    wrong++;
                }
            }
        }
    });

    const accuracy = answered > 0 ? Math.round((correct / answered) * 100) : 0;
    const passed = correct >= MIN_CORRECT_TO_PASS;

    return { answered, correct, wrong, accuracy, passed, totalPairs: totalPairs.value };
});

function clearTimers() {
    if (timerId) {
        clearInterval(timerId);
        timerId = null;
    }
    if (transitionTimerId) {
        clearTimeout(transitionTimerId);
        transitionTimerId = null;
    }
}

function focusInput(col, row) {
    const el = document.getElementById(`kp-input-${col}-${row}`);
    if (el && !el.disabled) {
        el.focus();
        activeRow.value = row;
    }
}

function startColumnTimer() {
    clearTimers();
    isTransitioning.value = false;
    timeLeft.value = COLUMN_TIME_LIMIT;
    activeRow.value = 0;

    nextTick(() => {
        setTimeout(() => focusInput(currentCol.value, 0), 60);
    });

    timerId = setInterval(() => {
        timeLeft.value -= 1;
        if (timeLeft.value <= 0) {
            clearInterval(timerId);
            timerId = null;
            if (currentCol.value + 1 < PRACTICE_COLUMNS.length) {
                moveToNextColumn('Waktu Kolom 1 habis — kolom otomatis berpindah ke Kolom 2 seperti di tes asli.');
            } else {
                finishPractice();
            }
        }
    }, 1000);
}

function moveToNextColumn(noticeText) {
    if (isTransitioning.value) return;
    isTransitioning.value = true;
    clearTimers();
    columnNotice.value = noticeText;
    currentCol.value += 1;
    startColumnTimer();
}

function finishPractice() {
    clearTimers();
    isTransitioning.value = false;
    phase.value = 'finished';

    if (stats.value.passed) {
        hasPassedOnce.value = true;
        emit('completed', { ...stats.value });
    }
}

function startPractice() {
    clearTimers();
    Object.keys(answers).forEach((k) => delete answers[k]);
    currentCol.value = 0;
    activeRow.value = 0;
    columnNotice.value = '';
    phase.value = 'running';
    startColumnTimer();
}

function isColumnComplete(colIdx) {
    const rows = PRACTICE_COLUMNS[colIdx].length - 1;
    for (let r = 0; r < rows; r++) {
        if (!answers[`${colIdx}-${r}`]) return false;
    }
    return true;
}

function onDigitInput(col, row, event) {
    if (phase.value !== 'running' || col !== currentCol.value || isTransitioning.value) return;

    const raw = String(event.target.value ?? '').replace(/\D/g, '');
    const digit = raw ? raw.slice(-1) : '';
    event.target.value = digit;

    const key = `${col}-${row}`;
    if (digit !== '') {
        answers[key] = digit;
        const maxRow = PRACTICE_COLUMNS[col].length - 2;
        if (isColumnComplete(col)) {
            isTransitioning.value = true;
            clearTimers();
            transitionTimerId = setTimeout(() => {
                if (col + 1 < PRACTICE_COLUMNS.length) {
                    isTransitioning.value = false;
                    moveToNextColumn('Kolom 1 selesai diisi! Lanjutkan ke Kolom 2 secara mandiri dari bawah ke atas.');
                } else {
                    finishPractice();
                }
            }, 350);
        } else if (row < maxRow) {
            focusInput(col, row + 1);
        }
    } else {
        delete answers[key];
    }
}

function onKeyDown(col, row, event) {
    if (phase.value !== 'running' || col !== currentCol.value) return;
    const maxRow = PRACTICE_COLUMNS[col].length - 2;

    if (event.key === 'Backspace' && !event.target.value && row > 0) {
        event.preventDefault();
        focusInput(col, row - 1);
    } else if (event.key === 'ArrowUp' && row < maxRow) {
        event.preventDefault();
        focusInput(col, row + 1);
    } else if (event.key === 'ArrowDown' && row > 0) {
        event.preventDefault();
        focusInput(col, row - 1);
    }
}

function getCellStatus(col, row) {
    const val = answers[`${col}-${row}`];
    if (val === undefined || val === '') return 'empty';
    return val === getExpectedDigit(col, row) ? 'correct' : 'wrong';
}

watch(
    () => props.active,
    (isActive) => {
        if (!isActive && phase.value === 'running') {
            clearTimers();
            isTransitioning.value = false;
            phase.value = 'ready';
        }
    }
);

onBeforeUnmount(() => {
    clearTimers();
});
</script>

<template>
    <div class="space-y-4">
        <!-- Practice Mode Header -->
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-brand/25 bg-brand/5 px-4 py-3">
            <div class="space-y-0.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded bg-brand px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                        Mode Latihan
                    </span>
                    <span class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">
                        Simulasi Mini Kraepelin (2 Kolom × 6 Penjumlahan)
                    </span>
                </div>
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400">
                    Hasil latihan <strong>tidak memengaruhi nilai tes</strong>. Selesaikan simulasi (minimal {{ MIN_CORRECT_TO_PASS }} jawaban benar) untuk membuka tahap mulai tes.
                </p>
            </div>

            <button
                v-if="phase !== 'ready'"
                type="button"
                @click="startPractice"
                class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-md border border-zinc-300 bg-white px-3 text-[11px] font-semibold text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
            >
                <RotateCcw class="h-3.5 w-3.5" />
                <span>Ulangi Latihan</span>
            </button>
        </div>

        <!-- Ready State -->
        <div
            v-if="phase === 'ready'"
            class="rounded-lg border border-zinc-200 bg-zinc-50 p-5 text-center dark:border-zinc-800 dark:bg-zinc-900/70"
        >
            <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-brand/10 text-brand-fg">
                <Play class="h-5 w-5" />
            </div>
            <h3 class="mt-3 text-sm font-semibold text-zinc-950 dark:text-white">
                Siap Mencoba Simulasi Kraepelin?
            </h3>
            <p class="mx-auto mt-1.5 max-w-lg leading-relaxed text-zinc-600 dark:text-zinc-300">
                Anda akan mencoba <strong>2 kolom latihan</strong> dengan timer simulasi <strong>{{ COLUMN_TIME_LIMIT }} detik per kolom</strong>.
                Mulailah mengetik dari <strong>paling bawah ke atas</strong>; kursor akan naik otomatis setelah Anda mengetik 1 digit satuan, dan kolom akan berpindah otomatis ke kanan.
            </p>
            <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-[11px] text-zinc-500">
                <span class="rounded border border-zinc-200 bg-white px-2.5 py-1 dark:border-zinc-700 dark:bg-zinc-950">
                    Kolom 1: Dilengkapi panduan hitung langsung
                </span>
                <span class="rounded border border-zinc-200 bg-white px-2.5 py-1 dark:border-zinc-700 dark:bg-zinc-950">
                    Kolom 2: Coba mandiri seperti tes asli
                </span>
            </div>
            <button
                type="button"
                @click="startPractice"
                class="mt-5 inline-flex h-9 items-center gap-2 rounded-md bg-brand px-5 text-xs font-semibold text-white transition hover:bg-brand-hover"
            >
                <Play class="h-3.5 w-3.5" />
                <span>Mulai Simulasi Latihan</span>
            </button>
        </div>

        <!-- Running State -->
        <div v-else-if="phase === 'running'" class="space-y-4">
            <!-- Mini Top HUD -->
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-2.5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 font-mono text-xs font-semibold text-zinc-800 dark:text-zinc-200">
                        <Layers class="h-3.5 w-3.5 text-brand-fg" />
                        Kolom {{ currentCol + 1 }} / {{ PRACTICE_COLUMNS.length }}
                    </span>
                    <span class="text-[11px] text-zinc-500">
                        Benar: <strong class="font-mono text-emerald-600 dark:text-emerald-400">{{ stats.correct }}</strong> / {{ stats.answered }} terisi
                    </span>
                </div>

                <div
                    class="flex items-center gap-1.5 rounded-md border px-2.5 py-1 font-mono text-sm font-bold tabular-nums"
                    :class="
                        timeLeft <= 5
                            ? 'border-rose-300 bg-rose-50 text-rose-600 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-400'
                            : 'border-zinc-200 bg-white text-brand-fg dark:border-zinc-700 dark:bg-zinc-950'
                    "
                >
                    <Clock class="h-3.5 w-3.5" />
                    <span>{{ timeLeft }}s</span>
                </div>
            </div>

            <!-- Live Guidance Pill -->
            <div
                v-if="columnNotice"
                class="flex items-center gap-2 rounded-md border border-brand/30 bg-brand/10 px-3.5 py-2 text-[11px] font-medium text-brand-fg"
            >
                <Info class="h-3.5 w-3.5 shrink-0" />
                <span>{{ columnNotice }}</span>
            </div>

            <div class="grid grid-cols-1 items-start gap-4 md:grid-cols-5">
                <!-- Practice Columns -->
                <div class="flex justify-center gap-5 rounded-lg border border-zinc-200 bg-zinc-50/70 px-4 py-5 dark:border-zinc-800 dark:bg-zinc-900/50 md:col-span-3">
                    <div
                        v-for="(column, colIndex) in PRACTICE_COLUMNS"
                        :key="colIndex"
                        class="w-[116px] shrink-0 rounded-lg border px-3 py-3.5 transition-all"
                        :class="
                            colIndex === currentCol
                                ? 'border-brand bg-white shadow-sm ring-2 ring-brand/20 dark:bg-zinc-950'
                                : 'pointer-events-none select-none border-zinc-200 bg-zinc-100/70 opacity-40 dark:border-zinc-800 dark:bg-zinc-900/40'
                        "
                    >
                        <div
                            class="mb-2.5 text-center font-mono text-[11px] font-semibold uppercase tracking-wider"
                            :class="colIndex === currentCol ? 'text-brand-fg' : 'text-zinc-500'"
                        >
                            Latihan K-{{ colIndex + 1 }}
                        </div>

                        <div class="flex flex-col items-center">
                            <template v-for="revIdx in column.length" :key="revIdx">
                                <div class="py-0.5 font-mono text-base font-bold leading-none tabular-nums text-zinc-900 dark:text-zinc-100">
                                    {{ column[column.length - revIdx] }}
                                </div>

                                <div
                                    v-if="column.length - revIdx > 0"
                                    class="my-1 flex items-center gap-1.5"
                                >
                                    <input
                                        :id="`kp-input-${colIndex}-${column.length - revIdx - 1}`"
                                        type="text"
                                        inputmode="numeric"
                                        maxlength="1"
                                        autocomplete="off"
                                        :disabled="colIndex !== currentCol"
                                        :value="answers[`${colIndex}-${column.length - revIdx - 1}`] ?? ''"
                                        @focus="activeRow = column.length - revIdx - 1"
                                        @input="onDigitInput(colIndex, column.length - revIdx - 1, $event)"
                                        @keydown="onKeyDown(colIndex, column.length - revIdx - 1, $event)"
                                        class="h-8 w-11 rounded-md border text-center font-mono text-sm font-bold tabular-nums transition focus:outline-none focus:ring-2"
                                        :class="
                                            getCellStatus(colIndex, column.length - revIdx - 1) === 'correct'
                                                ? 'border-emerald-500 bg-emerald-50 text-emerald-700 focus:ring-emerald-300 dark:border-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                : getCellStatus(colIndex, column.length - revIdx - 1) === 'wrong'
                                                    ? 'border-rose-500 bg-rose-50 text-rose-700 focus:ring-rose-300 dark:border-rose-700 dark:bg-rose-950/60 dark:text-rose-300'
                                                    : colIndex === currentCol
                                                        ? 'border-zinc-300 bg-zinc-50 text-brand-fg focus:border-brand focus:ring-brand/25 dark:border-zinc-700 dark:bg-zinc-900'
                                                        : 'border-zinc-200 bg-transparent text-zinc-500 dark:border-zinc-800'
                                        "
                                    />
                                    <span
                                        v-if="getCellStatus(colIndex, column.length - revIdx - 1) === 'wrong'"
                                        class="font-mono text-[10px] font-bold text-rose-600 dark:text-rose-400"
                                        :title="`Seharusnya ${getExpectedDigit(colIndex, column.length - revIdx - 1)}`"
                                    >
                                        →{{ getExpectedDigit(colIndex, column.length - revIdx - 1) }}
                                    </span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Side Live Guide -->
                <div class="space-y-3 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950 md:col-span-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">
                        Panduan Kotak Aktif
                    </p>

                    <div
                        v-if="currentCol === 0 && activeHint"
                        class="rounded-md border border-brand/25 bg-brand/5 p-3"
                    >
                        <p class="text-[11px] text-zinc-500">Penjumlahan baris aktif (dari bawah):</p>
                        <p class="mt-1 font-mono text-base font-bold text-zinc-950 dark:text-white">
                            {{ activeHint.a }} + {{ activeHint.b }} = {{ activeHint.sum }}
                        </p>
                        <p class="mt-1 text-[11px] text-brand-fg">
                            Ketik digit satuannya saja:
                            <span class="ml-1 inline-flex h-5 w-5 items-center justify-center rounded bg-brand font-mono text-xs font-bold text-white">
                                {{ activeHint.unit }}
                            </span>
                        </p>
                    </div>

                    <div
                        v-else
                        class="rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900"
                    >
                        <p class="font-semibold text-zinc-900 dark:text-zinc-100">Mode Mandiri (Kolom 2)</p>
                        <p class="mt-1 leading-relaxed text-zinc-600 dark:text-zinc-300">
                            Coba hitung sendiri dari bawah ke atas tanpa bantuan rumus. Fokus pada ritme yang stabil!
                        </p>
                    </div>

                    <ul class="space-y-1.5 text-[11px] text-zinc-600 dark:text-zinc-400">
                        <li>• Ketik 1 angka → kursor <strong>otomatis naik</strong>.</li>
                        <li>• Tekan <kbd class="rounded border border-zinc-300 px-1 py-0.5 font-mono text-[10px] dark:border-zinc-700">Backspace</kbd> pada kotak kosong untuk turun.</li>
                        <li>• Kotak hijau = tepat, merah = keliru (akan muncul angka satuan yang benar).</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Finished State -->
        <div
            v-else
            class="rounded-lg border p-5"
            :class="
                stats.passed
                    ? 'border-emerald-200 bg-emerald-50/70 dark:border-emerald-900/70 dark:bg-emerald-950/30'
                    : 'border-amber-200 bg-amber-50/80 dark:border-amber-900/70 dark:bg-amber-950/30'
            "
        >
            <div class="flex items-start gap-3">
                <CheckCircle2
                    v-if="stats.passed"
                    class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400"
                />
                <AlertCircle
                    v-else
                    class="mt-0.5 h-5 w-5 shrink-0 text-amber-600 dark:text-amber-400"
                />
                <div class="flex-1 space-y-3">
                    <div>
                        <h3
                            class="text-sm font-semibold"
                            :class="
                                stats.passed
                                    ? 'text-emerald-900 dark:text-emerald-200'
                                    : 'text-amber-900 dark:text-amber-200'
                            "
                        >
                            {{
                                stats.passed
                                    ? 'Simulasi Latihan Kraepelin Selesai!'
                                    : 'Latihan Belum Memenuhi Target Minimal'
                            }}
                        </h3>
                        <p
                            class="mt-1 leading-relaxed"
                            :class="
                                stats.passed
                                    ? 'text-emerald-800/90 dark:text-emerald-300/90'
                                    : 'text-amber-800/90 dark:text-amber-300/90'
                            "
                        >
                            <template v-if="stats.passed">
                                Anda sudah mencoba alur pengerjaan bawah-ke-atas dan perpindahan kolom otomatis. Anda dapat mengulang latihan jika ingin pemanasan tambahan, atau lanjut ke tahap konfirmasi mulai tes.
                            </template>
                            <template v-else>
                                Anda baru menjawab benar <strong>{{ stats.correct }}</strong> dari minimal <strong>{{ MIN_CORRECT_TO_PASS }}</strong> penjumlahan. Silakan ulangi simulasi sebentar agar Anda benar-benar siap sebelum timer resmi berjalan.
                            </template>
                        </p>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 sm:max-w-md">
                        <div class="rounded-md border border-zinc-200/80 bg-white p-2.5 text-center dark:border-zinc-800 dark:bg-zinc-950">
                            <p class="text-[10px] uppercase tracking-wider text-zinc-500">Terisi</p>
                            <p class="mt-0.5 font-mono text-base font-bold text-zinc-900 dark:text-white">
                                {{ stats.answered }}<span class="text-xs text-zinc-400">/{{ stats.totalPairs }}</span>
                            </p>
                        </div>
                        <div class="rounded-md border border-zinc-200/80 bg-white p-2.5 text-center dark:border-zinc-800 dark:bg-zinc-950">
                            <p class="text-[10px] uppercase tracking-wider text-zinc-500">Benar</p>
                            <p class="mt-0.5 font-mono text-base font-bold text-emerald-600 dark:text-emerald-400">
                                {{ stats.correct }}
                            </p>
                        </div>
                        <div class="rounded-md border border-zinc-200/80 bg-white p-2.5 text-center dark:border-zinc-800 dark:bg-zinc-950">
                            <p class="text-[10px] uppercase tracking-wider text-zinc-500">Akurasi</p>
                            <p class="mt-0.5 font-mono text-base font-bold text-brand-fg">
                                {{ stats.accuracy }}%
                            </p>
                        </div>
                    </div>

                    <div v-if="!stats.passed">
                        <button
                            type="button"
                            @click="startPractice"
                            class="inline-flex h-8 items-center gap-1.5 rounded-md bg-brand px-4 text-xs font-semibold text-white transition hover:bg-brand-hover"
                        >
                            <RotateCcw class="h-3.5 w-3.5" />
                            <span>Ulangi Simulasi Latihan</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
