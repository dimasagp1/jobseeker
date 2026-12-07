<script setup>
import { ref, reactive, computed, onMounted, onBeforeUnmount } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Clock, CheckCircle2, Send, Loader2, AlertCircle } from 'lucide-vue-next';
import { postWithCsrfRetry, refreshCsrfToken } from '@/utils/csrfRequest';

const props = defineProps({
    application: { type: Object, required: true },
    testId: { type: Number, required: true },
    questions: { type: Array, required: true },
    savedAnswers: { type: Object, default: () => ({}) },
    remainingSeconds: { type: Number, default: 900 },
    submitUrl: { type: String, required: true },
    autoSaveUrl: { type: String, required: true },
    refreshCsrfUrl: { type: String, default: '/seeker/session/refresh-csrf' },
});

const storageKey = `disc_vue_answers_${props.testId}`;
const answers = reactive({});
const secondsLeft = ref(Math.max(0, Math.floor(props.remainingSeconds)));
const saveStatus = ref(''); // '' | 'saving' | 'saved'
const isSubmitting = ref(false);
const validationMessage = ref('');

let timerId = null;
let autoSaveTimer = null;
let keepAliveId = null;

function hydrateAnswers() {
    let source = {};
    if (props.savedAnswers && typeof props.savedAnswers === 'object') {
        source = { ...props.savedAnswers };
    }
    try {
        const local = JSON.parse(localStorage.getItem(storageKey) || '{}');
        if (local && typeof local === 'object') {
            source = { ...source, ...local };
        }
    } catch {
        // ignore
    }

    props.questions.forEach((q) => {
        const existing = source[q.number] || source[String(q.number)] || {};
        answers[q.number] = {
            p: existing.p ? Number(existing.p) : null,
            k: existing.k ? Number(existing.k) : null,
        };
    });
}

const completedCount = computed(() =>
    props.questions.filter((q) => answers[q.number]?.p && answers[q.number]?.k).length
);

const progressPercent = computed(() =>
    props.questions.length ? Math.round((completedCount.value / props.questions.length) * 100) : 0
);

const formattedTime = computed(() => {
    const mins = Math.floor(secondsLeft.value / 60);
    const secs = secondsLeft.value % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

function selectChoice(qNum, type, optionIndex) {
    validationMessage.value = '';
    if (!answers[qNum]) answers[qNum] = { p: null, k: null };

    // P dan K tidak boleh di baris pernyataan yang sama
    if (type === 'p') {
        answers[qNum].p = optionIndex;
        if (answers[qNum].k === optionIndex) answers[qNum].k = null;
    } else {
        answers[qNum].k = optionIndex;
        if (answers[qNum].p === optionIndex) answers[qNum].p = null;
    }

    persistDraft();
}

function buildPayload() {
    const out = {};
    props.questions.forEach((q) => {
        const row = answers[q.number];
        if (row && (row.p || row.k)) {
            out[q.number] = {};
            if (row.p) out[q.number].p = String(row.p);
            if (row.k) out[q.number].k = String(row.k);
        }
    });
    return out;
}

function persistDraft() {
    const payload = buildPayload();
    try {
        localStorage.setItem(storageKey, JSON.stringify(payload));
    } catch {
        // ignore
    }

    saveStatus.value = 'saving';
    if (autoSaveTimer) clearTimeout(autoSaveTimer);
    autoSaveTimer = setTimeout(async () => {
        try {
            await postWithCsrfRetry(
                props.autoSaveUrl,
                { answers: payload },
                { refreshUrl: props.refreshCsrfUrl }
            );
            saveStatus.value = 'saved';
        } catch {
            saveStatus.value = '';
        }
    }, 900);
}

function scrollToQuestion(num) {
    const el = document.getElementById(`disc-q-${num}`);
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function submitTest(force = false) {
    if (isSubmitting.value) return;

    if (!force) {
        const missing = props.questions.find((q) => !answers[q.number]?.p || !answers[q.number]?.k);
        if (missing) {
            validationMessage.value = `Nomor ${missing.number} belum lengkap (harus memiliki 1 pilihan P dan 1 pilihan K).`;
            scrollToQuestion(missing.number);
            return;
        }
        if (!confirm('Kirim seluruh jawaban Tes D.I.S.C. sekarang? Jawaban tidak dapat diubah setelah dikirim.')) {
            return;
        }
    }

    isSubmitting.value = true;
    if (timerId) clearInterval(timerId);
    if (autoSaveTimer) clearTimeout(autoSaveTimer);
    if (keepAliveId) clearInterval(keepAliveId);

    const payload = buildPayload();
    router.post(
        props.submitUrl,
        { answers: payload },
        {
            onSuccess: () => {
                try {
                    localStorage.removeItem(storageKey);
                } catch {
                    // ignore
                }
            },
            onError: () => {
                isSubmitting.value = false;
            },
        }
    );
}

onMounted(() => {
    hydrateAnswers();
    if (secondsLeft.value <= 0) {
        submitTest(true);
        return;
    }
    timerId = setInterval(() => {
        secondsLeft.value -= 1;
        if (secondsLeft.value <= 0) {
            clearInterval(timerId);
            submitTest(true);
        }
    }, 1000);
    keepAliveId = setInterval(() => {
        refreshCsrfToken(props.refreshCsrfUrl).catch(() => {});
    }, 180000);
});

onBeforeUnmount(() => {
    if (timerId) clearInterval(timerId);
    if (autoSaveTimer) clearTimeout(autoSaveTimer);
    if (keepAliveId) clearInterval(keepAliveId);
});
</script>

<template>
    <Head title="Pengerjaan Tes D.I.S.C." />
    <div class="min-h-screen bg-zinc-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
        <!-- Sticky Test Header -->
        <header class="sticky top-0 z-30 border-b border-zinc-200 bg-white/95 backdrop-blur dark:border-zinc-800 dark:bg-zinc-950/95">
            <div class="mx-auto max-w-6xl px-4 py-3 sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="rounded bg-brand/10 px-2 py-0.5 text-[11px] font-semibold text-brand-fg">D.I.S.C.</span>
                            <h1 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ application.job_title }}</h1>
                            <span
                                v-if="saveStatus === 'saved'"
                                class="inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300"
                            >
                                <CheckCircle2 class="h-3 w-3" /> Tersimpan
                            </span>
                            <span v-else-if="saveStatus === 'saving'" class="text-[10px] text-zinc-400">Menyimpan...</span>
                        </div>
                        <p class="mt-0.5 text-[11px] text-zinc-500">
                            Terisi lengkap: <strong class="font-mono text-zinc-800 dark:text-zinc-200">{{ completedCount }} / {{ questions.length }}</strong> nomor
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <div
                            class="flex items-center gap-1.5 rounded-md border px-3 py-1.5 font-mono text-sm font-bold tabular-nums"
                            :class="
                                secondsLeft <= 120
                                    ? 'border-rose-300 bg-rose-50 text-rose-600 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-400'
                                    : 'border-zinc-200 bg-zinc-50 text-zinc-900 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-100'
                            "
                        >
                            <Clock class="h-3.5 w-3.5" />
                            <span>{{ formattedTime }}</span>
                        </div>

                        <button
                            type="button"
                            :disabled="isSubmitting"
                            @click="submitTest(false)"
                            class="inline-flex h-9 items-center gap-1.5 rounded-md bg-brand px-4 text-xs font-semibold text-white transition hover:bg-brand-hover disabled:opacity-60"
                        >
                            <Loader2 v-if="isSubmitting" class="h-3.5 w-3.5 animate-spin" />
                            <Send v-else class="h-3.5 w-3.5" />
                            <span>Kirim Jawaban</span>
                        </button>
                    </div>
                </div>

                <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-900">
                    <div class="h-full bg-brand transition-all duration-300" :style="{ width: `${progressPercent}%` }" />
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl space-y-5 px-4 py-6 sm:px-6">
            <!-- Quick Number Navigator -->
            <div class="rounded-lg border border-zinc-200 bg-white p-3.5 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="mb-2 flex items-center justify-between text-[11px] text-zinc-500">
                    <span class="font-medium">Navigasi Nomor Soal</span>
                    <span>Hijau = P &amp; K lengkap</span>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="q in questions"
                        :key="q.number"
                        type="button"
                        @click="scrollToQuestion(q.number)"
                        class="h-7 w-7 rounded border font-mono text-[11px] font-semibold transition"
                        :class="
                            answers[q.number]?.p && answers[q.number]?.k
                                ? 'border-brand/40 bg-brand/15 text-brand-fg'
                                : 'border-zinc-200 bg-zinc-50 text-zinc-500 hover:border-zinc-400 dark:border-zinc-800 dark:bg-zinc-900'
                        "
                    >
                        {{ q.number }}
                    </button>
                </div>
            </div>

            <!-- Validation Notice -->
            <div v-if="validationMessage" class="flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300">
                <AlertCircle class="h-4 w-4 shrink-0" />
                <span>{{ validationMessage }}</span>
            </div>

            <!-- 24 DISC Cards -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="q in questions"
                    :id="`disc-q-${q.number}`"
                    :key="q.number"
                    class="rounded-lg border bg-white p-4 transition dark:bg-zinc-950"
                    :class="
                        answers[q.number]?.p && answers[q.number]?.k
                            ? 'border-brand/40'
                            : 'border-zinc-200 dark:border-zinc-800'
                    "
                >
                    <div class="mb-3 flex items-center justify-between border-b border-zinc-100 pb-2.5 dark:border-zinc-800/80">
                        <div class="flex items-center gap-2">
                            <span class="flex h-6 w-6 items-center justify-center rounded bg-brand font-mono text-[11px] font-bold text-white">
                                {{ q.number }}
                            </span>
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Kelompok {{ q.number }}</span>
                        </div>
                        <CheckCircle2 v-if="answers[q.number]?.p && answers[q.number]?.k" class="h-4 w-4 text-brand-fg" />
                    </div>

                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="text-[10px] font-semibold uppercase tracking-wider text-zinc-400">
                                <th class="w-9 pb-2 text-center">P</th>
                                <th class="w-9 pb-2 text-center">K</th>
                                <th class="pb-2 pl-2">Pernyataan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-900">
                            <tr v-for="(optText, idx) in q.options" :key="idx">
                                <td class="py-2 text-center">
                                    <button
                                        type="button"
                                        @click="selectChoice(q.number, 'p', idx + 1)"
                                        :aria-label="`Nomor ${q.number} Paling baris ${idx + 1}`"
                                        class="inline-flex h-5 w-5 items-center justify-center rounded-full border transition"
                                        :class="
                                            answers[q.number]?.p === idx + 1
                                                ? 'border-brand bg-brand text-white'
                                                : 'border-zinc-300 bg-white hover:border-brand dark:border-zinc-700 dark:bg-zinc-900'
                                        "
                                    >
                                        <span v-if="answers[q.number]?.p === idx + 1" class="h-1.5 w-1.5 rounded-full bg-white" />
                                    </button>
                                </td>
                                <td class="py-2 text-center">
                                    <button
                                        type="button"
                                        @click="selectChoice(q.number, 'k', idx + 1)"
                                        :aria-label="`Nomor ${q.number} Kurang baris ${idx + 1}`"
                                        class="inline-flex h-5 w-5 items-center justify-center rounded-full border transition"
                                        :class="
                                            answers[q.number]?.k === idx + 1
                                                ? 'border-rose-600 bg-rose-600 text-white'
                                                : 'border-zinc-300 bg-white hover:border-rose-500 dark:border-zinc-700 dark:bg-zinc-900'
                                        "
                                    >
                                        <span v-if="answers[q.number]?.k === idx + 1" class="h-1.5 w-1.5 rounded-full bg-white" />
                                    </button>
                                </td>
                                <td class="py-2 pl-2 leading-snug text-zinc-700 dark:text-zinc-200">{{ optText }}</td>
                            </tr>
                        </tbody>
                    </table>
                </article>
            </div>

            <!-- Footer Submit -->
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                <p class="text-xs text-zinc-500">
                    Pastikan seluruh <strong>{{ questions.length }} nomor</strong> telah diisi sebelum menekan tombol kirim.
                </p>
                <button
                    type="button"
                    :disabled="isSubmitting"
                    @click="submitTest(false)"
                    class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-5 text-xs font-semibold text-white transition hover:bg-brand-hover disabled:opacity-60"
                >
                    <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin" />
                    <Send v-else class="h-4 w-4" />
                    <span>Selesai &amp; Kirim Jawaban D.I.S.C.</span>
                </button>
            </div>
        </main>
    </div>
</template>
