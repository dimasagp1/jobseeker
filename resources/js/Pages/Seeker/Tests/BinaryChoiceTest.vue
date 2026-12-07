<script setup>
import { ref, reactive, computed, onMounted, onBeforeUnmount } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Clock, CheckCircle2, Send, Loader2, AlertCircle } from 'lucide-vue-next';
import { postWithCsrfRetry, refreshCsrfToken } from '@/utils/csrfRequest';

const props = defineProps({
    testType: { type: String, required: true }, // msdt | papi
    badgeLabel: { type: String, required: true },
    title: { type: String, required: true },
    application: { type: Object, required: true },
    testId: { type: Number, required: true },
    questions: { type: Array, required: true },
    savedAnswers: { type: Object, default: () => ({}) },
    remainingSeconds: { type: Number, default: 1800 },
    submitUrl: { type: String, required: true },
    autoSaveUrl: { type: String, required: true },
    refreshCsrfUrl: { type: String, default: '/seeker/session/refresh-csrf' },
});

const storageKey = `${props.testType}_vue_answers_${props.testId}`;
const answers = reactive({});
const secondsLeft = ref(Math.max(0, Math.floor(props.remainingSeconds)));
const saveStatus = ref('');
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
        const val = source[q.number] ?? source[String(q.number)] ?? null;
        if (val === 'a' || val === 'b') {
            answers[q.number] = val;
        }
    });
}

const completedCount = computed(() =>
    props.questions.filter((q) => answers[q.number] === 'a' || answers[q.number] === 'b').length
);

const progressPercent = computed(() =>
    props.questions.length ? Math.round((completedCount.value / props.questions.length) * 100) : 0
);

const formattedTime = computed(() => {
    const mins = Math.floor(secondsLeft.value / 60);
    const secs = secondsLeft.value % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

function selectOption(qNum, val) {
    validationMessage.value = '';
    answers[qNum] = val;
    persistDraft();
}

function buildPayload() {
    const out = {};
    props.questions.forEach((q) => {
        if (answers[q.number] === 'a' || answers[q.number] === 'b') {
            out[q.number] = answers[q.number];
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
    const el = document.getElementById(`q-item-${num}`);
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function submitTest(force = false) {
    if (isSubmitting.value) return;

    if (!force) {
        const missing = props.questions.find((q) => !answers[q.number]);
        if (missing) {
            validationMessage.value = `Nomor ${missing.number} belum dijawab. Silakan pilih opsi A atau B terlebih dahulu.`;
            scrollToQuestion(missing.number);
            return;
        }
        if (!confirm(`Kirim seluruh jawaban ${props.title} sekarang? Jawaban tidak dapat diubah setelah dikirim.`)) {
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
    <Head :title="`Pengerjaan ${title}`" />
    <div class="min-h-screen bg-zinc-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
        <!-- Sticky Test Header -->
        <header class="sticky top-0 z-30 border-b border-zinc-200 bg-white/95 backdrop-blur dark:border-zinc-800 dark:bg-zinc-950/95">
            <div class="mx-auto max-w-4xl px-4 py-3 sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="rounded bg-brand/10 px-2 py-0.5 text-[11px] font-semibold text-brand-fg">{{ badgeLabel }}</span>
                            <h1 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ title }}</h1>
                            <span
                                v-if="saveStatus === 'saved'"
                                class="inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300"
                            >
                                <CheckCircle2 class="h-3 w-3" /> Tersimpan
                            </span>
                            <span v-else-if="saveStatus === 'saving'" class="text-[10px] text-zinc-400">Menyimpan...</span>
                        </div>
                        <p class="mt-0.5 text-[11px] text-zinc-500">
                            {{ application.job_title }} · Terisi <strong class="font-mono text-zinc-800 dark:text-zinc-200">{{ completedCount }} / {{ questions.length }}</strong>
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <div
                            class="flex items-center gap-1.5 rounded-md border px-3 py-1.5 font-mono text-sm font-bold tabular-nums"
                            :class="
                                secondsLeft <= 180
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
                            <span>Kirim</span>
                        </button>
                    </div>
                </div>

                <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-900">
                    <div class="h-full bg-brand transition-all duration-300" :style="{ width: `${progressPercent}%` }" />
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-4xl space-y-5 px-4 py-6 sm:px-6">
            <!-- Quick Number Grid -->
            <details class="rounded-lg border border-zinc-200 bg-white p-3.5 dark:border-zinc-800 dark:bg-zinc-950" open>
                <summary class="cursor-pointer text-xs font-semibold text-zinc-700 dark:text-zinc-200">
                    Navigasi Cepat ({{ completedCount }}/{{ questions.length }} terjawab)
                </summary>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    <button
                        v-for="q in questions"
                        :key="q.number"
                        type="button"
                        @click="scrollToQuestion(q.number)"
                        class="h-6 w-7 rounded border font-mono text-[10px] font-semibold transition"
                        :class="
                            answers[q.number]
                                ? 'border-brand/40 bg-brand/15 text-brand-fg'
                                : 'border-zinc-200 bg-zinc-50 text-zinc-500 hover:border-zinc-400 dark:border-zinc-800 dark:bg-zinc-900'
                        "
                    >
                        {{ q.number }}
                    </button>
                </div>
            </details>

            <!-- Validation Notice -->
            <div v-if="validationMessage" class="flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300">
                <AlertCircle class="h-4 w-4 shrink-0" />
                <span>{{ validationMessage }}</span>
            </div>

            <!-- Question List -->
            <div class="space-y-3">
                <article
                    v-for="q in questions"
                    :id="`q-item-${q.number}`"
                    :key="q.number"
                    class="rounded-lg border bg-white p-4 transition dark:bg-zinc-950"
                    :class="answers[q.number] ? 'border-brand/40' : 'border-zinc-200 dark:border-zinc-800'"
                >
                    <div class="mb-3 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="flex h-6 min-w-[24px] items-center justify-center rounded bg-brand px-1.5 font-mono text-[11px] font-bold text-white">
                                {{ q.number }}
                            </span>
                            <span class="text-[11px] font-medium uppercase tracking-wider text-zinc-500">Pilih pernyataan yang paling sesuai</span>
                        </div>
                        <CheckCircle2 v-if="answers[q.number]" class="h-4 w-4 text-brand-fg" />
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

            <!-- Footer Submit -->
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                <p class="text-xs text-zinc-500">
                    Selesai <strong>{{ completedCount }}</strong> dari <strong>{{ questions.length }}</strong> pernyataan.
                </p>
                <button
                    type="button"
                    :disabled="isSubmitting"
                    @click="submitTest(false)"
                    class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-5 text-xs font-semibold text-white transition hover:bg-brand-hover disabled:opacity-60"
                >
                    <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin" />
                    <Send v-else class="h-4 w-4" />
                    <span>Kirim Jawaban {{ badgeLabel }}</span>
                </button>
            </div>
        </main>
    </div>
</template>
