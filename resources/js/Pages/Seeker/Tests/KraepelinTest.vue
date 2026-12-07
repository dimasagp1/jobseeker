<script setup>
import { ref, reactive, computed, onMounted, onBeforeUnmount, nextTick } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { AlertTriangle, WifiOff, Loader2, Clock, Layers, CheckCircle2, RefreshCw } from 'lucide-vue-next';
import { postWithCsrfRetry, refreshCsrfToken, syncCsrfMeta } from '@/utils/csrfRequest';

const props = defineProps({
    application: { type: Object, required: true },
    testId: { type: Number, required: true },
    questions: { type: Array, required: true },
    savedAnswers: { type: Object, default: () => ({}) },
    submitUrl: { type: String, required: true },
    autoSaveUrl: { type: String, default: '' },
    refreshCsrfUrl: { type: String, default: '/seeker/session/refresh-csrf' },
    columnTimeLimit: { type: Number, default: 30 },
});

const storageKey = `kraepelin_progress_${props.testId}`;
const totalColumns = computed(() => props.questions.length);
const currentCol = ref(0);
const timeLeft = ref(props.columnTimeLimit);
const answers = reactive({});
const isOffline = ref(false);
const cheatWarnings = ref(0);
const showWarningModal = ref(false);
const isSubmitting = ref(false);
const submitError = ref('');
const sessionExpiredError = ref(false);
const saveStatus = ref(''); // '' | 'saving' | 'saved'

let timerId = null;
let keepAliveId = null;
let colEndsAt = null;
let bypassBeforeUnload = false;

const progressPercent = computed(() => {
    if (!totalColumns.value) return 0;
    return Math.round(((currentCol.value + 1) / totalColumns.value) * 100);
});

const answeredCount = computed(() => Object.keys(answers).length);

function saveToLocal() {
    try {
        localStorage.setItem(
            storageKey,
            JSON.stringify({
                col: currentCol.value,
                colEndsAt,
                cheatWarnings: cheatWarnings.value,
                answers: { ...answers },
            })
        );
    } catch {
        // Ignore storage quota errors
    }
}

function loadSavedProgress() {
    // 1. Pulihkan cadangan jawaban dari database terlebih dahulu
    let maxServerCol = -1;
    if (props.savedAnswers && typeof props.savedAnswers === 'object') {
        Object.entries(props.savedAnswers).forEach(([key, val]) => {
            if (val !== null && val !== undefined && val !== '') {
                answers[key] = String(val);
                const colPart = Number(String(key).split('-')[0]);
                if (!Number.isNaN(colPart) && colPart > maxServerCol) {
                    maxServerCol = colPart;
                }
            }
        });
    }

    // 2. Overlay dengan progres terbaru di localStorage (lebih mutakhir per ketikan)
    let restoredLocalCol = false;
    let storedColEndsAt = null;
    try {
        const raw = localStorage.getItem(storageKey);
        if (raw) {
            const parsed = JSON.parse(raw);
            if (parsed.answers && typeof parsed.answers === 'object') {
                Object.assign(answers, parsed.answers);
            }
            if (typeof parsed.col === 'number' && parsed.col >= 0 && parsed.col < totalColumns.value) {
                currentCol.value = parsed.col;
                restoredLocalCol = true;
            }
            if (typeof parsed.colEndsAt === 'number' && Number.isFinite(parsed.colEndsAt)) {
                storedColEndsAt = parsed.colEndsAt;
            }
            if (typeof parsed.cheatWarnings === 'number' && parsed.cheatWarnings > 0) {
                cheatWarnings.value = Math.floor(parsed.cheatWarnings);
            }
        }
    } catch {
        // Ignore corrupt cache
    }

    if (!restoredLocalCol && maxServerCol >= 0 && maxServerCol < totalColumns.value) {
        currentCol.value = maxServerCol;
    }

    // Jika sebelumnya sudah mencapai batas peringatan pengawasan (3x), langsung kirim
    if (cheatWarnings.value >= 3) {
        timeLeft.value = 0;
        return { initialSeconds: 0, shouldFinishNow: true, autoCheatFinish: true };
    }

    // Lanjutkan sisa detik kolom aktif berdasarkan timestamp batas akhir kolom
    if (storedColEndsAt !== null) {
        const remainingMs = storedColEndsAt - Date.now();
        if (remainingMs > 0) {
            const remainingSec = Math.max(
                1,
                Math.min(props.columnTimeLimit, Math.ceil(remainingMs / 1000))
            );
            return { initialSeconds: remainingSec, shouldFinishNow: false, autoCheatFinish: false };
        }

        // Waktu kolom aktif sudah habis selama halaman dimuat ulang -> kunci kolom tersebut dan maju ke kolom berikutnya
        if (currentCol.value + 1 < totalColumns.value) {
            currentCol.value += 1;
            return { initialSeconds: props.columnTimeLimit, shouldFinishNow: false, autoCheatFinish: false };
        }

        // Kolom terakhir (K-50) sudah habis waktunya -> langsung kirim jawaban tersimpan
        colEndsAt = storedColEndsAt;
        timeLeft.value = 0;
        return { initialSeconds: 0, shouldFinishNow: true, autoCheatFinish: false };
    }

    return { initialSeconds: props.columnTimeLimit, shouldFinishNow: false, autoCheatFinish: false };
}

async function syncProgressToServer() {
    if (isSubmitting.value || isOffline.value) return;

    if (!props.autoSaveUrl) {
        try {
            await refreshCsrfToken(props.refreshCsrfUrl);
        } catch {
            // Abaikan error keep-alive sementara
        }
        return;
    }

    saveStatus.value = 'saving';
    try {
        const res = await postWithCsrfRetry(
            props.autoSaveUrl,
            { answers: { ...answers } },
            { refreshUrl: props.refreshCsrfUrl }
        );
        const data = res?.data || {};
        if (data.csrf_token) {
            syncCsrfMeta(data.csrf_token);
        }
        if (data.status === 'completed' && data.redirect) {
            bypassBeforeUnload = true;
            router.visit(data.redirect);
            return;
        }
        saveStatus.value = 'saved';
    } catch {
        saveStatus.value = '';
    }
}

function focusInput(col, row) {
    const el = document.getElementById(`k-input-${col}-${row}`);
    if (el && !el.disabled) {
        el.focus();
        el.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
    }
}

function focusColumnStart(col) {
    nextTick(() => {
        const colEl = document.getElementById(`k-col-${col}`);
        if (colEl) {
            colEl.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
        }
        // Cari baris kosong pertama dari bawah (row 0)
        const totalRows = (props.questions[col]?.length ?? 1) - 1;
        let targetRow = 0;
        for (let r = 0; r < totalRows; r++) {
            if (!answers[`${col}-${r}`]) {
                targetRow = r;
                break;
            }
        }
        setTimeout(() => focusInput(col, targetRow), 60);
    });
}

function startColumnTimer(initialSeconds = props.columnTimeLimit) {
    if (timerId) clearInterval(timerId);
    const clampedSeconds = Math.max(1, Math.min(props.columnTimeLimit, Math.ceil(initialSeconds)));
    colEndsAt = Date.now() + clampedSeconds * 1000;
    timeLeft.value = clampedSeconds;
    saveToLocal();
    focusColumnStart(currentCol.value);

    timerId = setInterval(() => {
        const remaining = Math.max(0, Math.ceil((colEndsAt - Date.now()) / 1000));
        timeLeft.value = remaining;
        if (remaining <= 0) {
            clearInterval(timerId);
            timerId = null;
            moveToNextColumn();
        }
    }, 250);
}

function moveToNextColumn() {
    if (currentCol.value + 1 < totalColumns.value) {
        currentCol.value += 1;
        colEndsAt = null;
        saveToLocal();
        // Cadangkan ke server tiap 2 kolom (tiap ±60 detik) agar sesi tetap aktif & data aman
        if (currentCol.value % 2 === 0) {
            syncProgressToServer();
        }
        startColumnTimer(props.columnTimeLimit);
    } else {
        colEndsAt = Date.now();
        timeLeft.value = 0;
        saveToLocal();
        finishTest();
    }
}

function onDigitInput(col, row, event) {
    const raw = String(event.target.value ?? '').replace(/\D/g, '');
    const digit = raw ? raw.slice(-1) : '';
    event.target.value = digit;

    const key = `${col}-${row}`;
    if (digit !== '') {
        answers[key] = digit;
        saveToLocal();
        const maxRow = (props.questions[col]?.length ?? 1) - 2;
        if (row < maxRow) {
            focusInput(col, row + 1);
        }
    } else {
        delete answers[key];
        saveToLocal();
    }
}

function onKeyDown(col, row, event) {
    if (event.key === 'Backspace' && !event.target.value && row > 0) {
        event.preventDefault();
        focusInput(col, row - 1);
    } else if (event.key === 'ArrowUp') {
        const maxRow = (props.questions[col]?.length ?? 1) - 2;
        if (row < maxRow) {
            event.preventDefault();
            focusInput(col, row + 1);
        }
    } else if (event.key === 'ArrowDown' && row > 0) {
        event.preventDefault();
        focusInput(col, row - 1);
    }
}

function resumeTest() {
    showWarningModal.value = false;
    focusColumnStart(currentCol.value);
}

function handleVisibilityChange() {
    if (document.hidden && !isSubmitting.value && !bypassBeforeUnload) {
        cheatWarnings.value += 1;
        saveToLocal();
        showWarningModal.value = true;
        if (cheatWarnings.value >= 3) {
            setTimeout(() => finishTest(), 1800);
        }
    }
}

function handleOnline() {
    isOffline.value = false;
}
function handleOffline() {
    isOffline.value = true;
}
function handleBeforeUnload(e) {
    if (!isSubmitting.value && !bypassBeforeUnload) {
        e.preventDefault();
        e.returnValue = 'Progres tes Kraepelin Anda belum selesai.';
    }
}

function reloadSafely() {
    saveToLocal();
    bypassBeforeUnload = true;
    window.location.reload();
}

async function finishTest() {
    if (isSubmitting.value) return;
    isSubmitting.value = true;
    submitError.value = '';
    sessionExpiredError.value = false;
    if (timerId) clearInterval(timerId);
    if (keepAliveId) clearInterval(keepAliveId);

    saveToLocal();

    try {
        const res = await postWithCsrfRetry(
            props.submitUrl,
            {
                answers: { ...answers },
                total_answered: Object.keys(answers).length,
                cheat_count: cheatWarnings.value,
            },
            { refreshUrl: props.refreshCsrfUrl }
        );

        const data = res?.data || {};
        if (data.status === 'success' && data.redirect) {
            try {
                localStorage.removeItem(storageKey);
            } catch {
                // ignore
            }
            bypassBeforeUnload = true;
            router.visit(data.redirect);
            return;
        }
        throw new Error(data.message || 'Gagal menyimpan jawaban ke server.');
    } catch (err) {
        sessionExpiredError.value = err?.code === 'SESSION_EXPIRED';
        submitError.value =
            err?.response?.data?.message ||
            err?.message ||
            'Koneksi terputus saat mengirim jawaban. Data aman di browser—coba kirim ulang.';
        isSubmitting.value = false;
    }
}

onMounted(() => {
    isOffline.value = !navigator.onLine;
    document.addEventListener('visibilitychange', handleVisibilityChange);
    window.addEventListener('online', handleOnline);
    window.addEventListener('offline', handleOffline);
    window.addEventListener('beforeunload', handleBeforeUnload);

    const restored = loadSavedProgress();
    if (restored.shouldFinishNow) {
        if (restored.autoCheatFinish) {
            showWarningModal.value = true;
        }
        finishTest();
        return;
    }

    startColumnTimer(restored.initialSeconds);
    // Ping keep-alive & autosave berkala tiap 2 menit sebagai pengaman tambahan sesi 25 menit
    keepAliveId = setInterval(() => {
        syncProgressToServer();
    }, 120000);
});

onBeforeUnmount(() => {
    if (timerId) clearInterval(timerId);
    if (keepAliveId) clearInterval(keepAliveId);
    document.removeEventListener('visibilitychange', handleVisibilityChange);
    window.removeEventListener('online', handleOnline);
    window.removeEventListener('offline', handleOffline);
    window.removeEventListener('beforeunload', handleBeforeUnload);
});
</script>

<template>
    <Head title="Pengerjaan Tes Kraepelin" />
    <div class="flex min-h-screen flex-col bg-zinc-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
        <!-- Offline Banner -->
        <div v-if="isOffline" class="flex items-center justify-center gap-2 bg-rose-600 px-4 py-2 text-xs font-semibold text-white">
            <WifiOff class="h-3.5 w-3.5" />
            Koneksi internet terputus. Jangan refresh halaman—progres tersimpan sementara di browser.
        </div>

        <!-- Sticky Focused Header -->
        <header class="sticky top-0 z-30 border-b border-zinc-200 bg-white/95 backdrop-blur dark:border-zinc-800 dark:bg-zinc-950/95">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="rounded bg-brand/10 px-2 py-0.5 text-[11px] font-semibold text-brand-fg">KRAEPELIN</span>
                        <h1 class="truncate text-sm font-semibold text-zinc-950 dark:text-white">{{ application.job_title }}</h1>
                        <span
                            v-if="saveStatus === 'saved'"
                            class="hidden items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300 sm:inline-flex"
                        >
                            <CheckCircle2 class="h-3 w-3" /> Tersimpan
                        </span>
                        <span v-else-if="saveStatus === 'saving'" class="hidden text-[10px] text-zinc-400 sm:inline">Menyimpan...</span>
                    </div>
                    <p class="mt-0.5 text-[11px] text-zinc-500">
                        Jumlahkan <strong>bawah ke atas</strong> · ketik digit terakhir saja · terisi <span class="font-mono font-semibold">{{ answeredCount }}</span>
                    </p>
                </div>

                <div class="flex items-center gap-4">
                    <div class="hidden text-right sm:block">
                        <div class="flex items-center justify-end gap-1 text-[10px] font-medium uppercase tracking-wider text-zinc-500">
                            <Layers class="h-3 w-3" /> Kolom Aktif
                        </div>
                        <p class="font-mono text-base font-semibold tabular-nums text-zinc-950 dark:text-white">
                            {{ currentCol + 1 }} <span class="text-zinc-400">/ {{ totalColumns }}</span>
                        </p>
                    </div>

                    <div
                        class="flex min-w-[96px] items-center justify-center gap-1.5 rounded-md border px-3 py-1.5 font-mono text-lg font-bold tabular-nums"
                        :class="
                            timeLeft <= 5
                                ? 'border-rose-300 bg-rose-50 text-rose-600 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-400'
                                : 'border-zinc-200 bg-zinc-50 text-brand-fg dark:border-zinc-800 dark:bg-zinc-900'
                        "
                    >
                        <Clock class="h-4 w-4" />
                        <span>{{ timeLeft }}s</span>
                    </div>
                </div>
            </div>

            <div class="h-1 w-full bg-zinc-100 dark:bg-zinc-900">
                <div class="h-full bg-brand transition-all duration-300" :style="{ width: `${progressPercent}%` }" />
            </div>
        </header>

        <!-- Retry Error Banner -->
        <div v-if="submitError" class="mx-auto mt-4 flex max-w-xl flex-wrap items-center justify-between gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-200">
            <span class="flex-1 leading-relaxed">{{ submitError }}</span>
            <div class="flex shrink-0 items-center gap-2">
                <button
                    v-if="sessionExpiredError"
                    type="button"
                    @click="reloadSafely"
                    class="inline-flex items-center gap-1 rounded-md border border-rose-300 bg-white px-3 py-1.5 font-semibold text-rose-700 hover:bg-rose-50 dark:border-rose-800 dark:bg-zinc-900 dark:text-rose-300"
                >
                    <RefreshCw class="h-3.5 w-3.5" />
                    <span>Muat Ulang</span>
                </button>
                <button type="button" @click="finishTest" class="shrink-0 rounded-md bg-rose-600 px-3 py-1.5 font-semibold text-white hover:bg-rose-700">
                    Kirim Ulang
                </button>
            </div>
        </div>

        <!-- Horizontal Scroll Columns Canvas -->
        <main class="flex-1 overflow-x-auto px-6 py-8">
            <div class="inline-flex items-start gap-5 pb-10">
                <div
                    v-for="(column, colIndex) in questions"
                    :id="`k-col-${colIndex}`"
                    :key="colIndex"
                    class="w-[92px] shrink-0 rounded-lg border px-3 py-4 transition-all duration-200"
                    :class="
                        colIndex === currentCol
                            ? 'border-brand bg-white shadow-sm ring-2 ring-brand/20 dark:bg-zinc-900'
                            : 'pointer-events-none select-none border-zinc-200 bg-zinc-100/70 opacity-25 dark:border-zinc-800 dark:bg-zinc-900/40'
                    "
                >
                    <div class="mb-3 text-center font-mono text-[11px] font-semibold uppercase tracking-wider" :class="colIndex === currentCol ? 'text-brand-fg' : 'text-zinc-500'">
                        K-{{ colIndex + 1 }}
                    </div>

                    <div class="flex flex-col items-center">
                        <template v-for="revIdx in column.length" :key="revIdx">
                            <!-- Top-to-bottom render of index (length - revIdx) -->
                            <div class="py-1 font-mono text-lg font-bold leading-none tabular-nums text-zinc-900 dark:text-zinc-100">
                                {{ column[column.length - revIdx] }}
                            </div>

                            <input
                                v-if="column.length - revIdx > 0"
                                :id="`k-input-${colIndex}-${column.length - revIdx - 1}`"
                                type="text"
                                inputmode="numeric"
                                maxlength="1"
                                autocomplete="off"
                                :disabled="colIndex !== currentCol || isSubmitting"
                                :value="answers[`${colIndex}-${column.length - revIdx - 1}`] ?? ''"
                                @input="onDigitInput(colIndex, column.length - revIdx - 1, $event)"
                                @keydown="onKeyDown(colIndex, column.length - revIdx - 1, $event)"
                                class="my-1 h-9 w-12 rounded-md border text-center font-mono text-base font-bold tabular-nums transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/25"
                                :class="
                                    colIndex === currentCol
                                        ? 'border-zinc-300 bg-zinc-50 text-brand-fg dark:border-zinc-700 dark:bg-zinc-950'
                                        : 'border-zinc-200 bg-transparent text-zinc-500 dark:border-zinc-800'
                                "
                            />
                        </template>
                    </div>
                </div>
            </div>
        </main>

        <!-- Anti-Cheat Overlay -->
        <div v-if="showWarningModal" class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/85 p-4 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6 text-center text-white">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-500/15 text-amber-400">
                    <AlertTriangle class="h-6 w-6" />
                </div>
                <h2 class="mt-4 text-base font-semibold">Peringatan Pengawasan Layar</h2>
                <p class="mt-2 text-xs leading-relaxed text-zinc-300">
                    Sistem mendeteksi Anda berpindah tab atau meninggalkan jendela tes. Ini adalah peringatan ke-<strong class="text-amber-300">{{ cheatWarnings }}</strong> dari 3.
                </p>
                <p v-if="cheatWarnings >= 3" class="mt-3 text-xs font-semibold text-rose-400">
                    Batas peringatan tercapai. Jawaban sedang dikirim otomatis...
                </p>
                <button
                    v-else
                    type="button"
                    @click="resumeTest"
                    class="mt-5 inline-flex h-9 items-center justify-center rounded-md bg-brand px-5 text-xs font-semibold text-white hover:bg-brand-hover"
                >
                    Kembali ke Tes
                </button>
            </div>
        </div>

        <!-- Submitting Overlay -->
        <div v-if="isSubmitting" class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/80 p-4 backdrop-blur-sm">
            <div class="rounded-lg border border-zinc-800 bg-zinc-900 px-8 py-6 text-center text-white">
                <Loader2 class="mx-auto h-7 w-7 animate-spin text-brand" />
                <p class="mt-3 text-sm font-semibold">Mengolah &amp; Menyimpan Hasil Kraepelin</p>
                <p class="mt-1 text-xs text-zinc-400">Mohon tunggu, jangan tutup halaman ini.</p>
            </div>
        </div>
    </div>
</template>
