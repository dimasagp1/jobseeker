<script setup>
import { Calendar, CheckCircle2, ClipboardList, MapPin, XCircle } from 'lucide-vue-next';

defineProps({
    questionnaire: {
        type: Object,
        default: () => ({
            has_answers: false,
            answered: 0,
            total: 16,
            is_complete: false,
            readiness: [],
            essays: [],
        }),
    },
    emptyMessage: {
        type: String,
        default: 'Belum ada jawaban kuesioner yang tercatat pada lamaran ini.',
    },
});

const isPositiveAnswer = (raw) => String(raw ?? '').trim().toLowerCase() === 'ya';
</script>

<template>
    <div v-if="questionnaire?.has_answers" class="space-y-6 text-xs">
        <!-- Ringkasan Kuesioner -->
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-zinc-200 bg-zinc-50/80 px-4 py-3 dark:border-zinc-800 dark:bg-zinc-900/60">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-md bg-brand/10 text-brand-fg">
                    <ClipboardList class="h-4 w-4" />
                </span>
                <div>
                    <p class="font-semibold text-zinc-900 dark:text-zinc-100">Ringkasan Jawaban Kuesioner</p>
                    <p class="text-[11px] text-zinc-500">
                        {{ questionnaire.answered }} dari {{ questionnaire.total }} pertanyaan terjawab saat melamar.
                    </p>
                </div>
            </div>
            <span
                class="rounded-md border px-2.5 py-1 text-[11px] font-semibold"
                :class="questionnaire.is_complete
                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'
                    : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-300'"
            >
                {{ questionnaire.is_complete ? `Lengkap (${questionnaire.answered}/${questionnaire.total})` : `Sebagian (${questionnaire.answered}/${questionnaire.total})` }}
            </span>
        </div>

        <!-- Bagian I: Kualifikasi & Kesediaan -->
        <div class="space-y-3">
            <h3 class="border-b border-zinc-200 pb-2 text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                Bagian I · Kualifikasi & Kesediaan
            </h3>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div
                    v-for="item in questionnaire.readiness"
                    :key="item.key"
                    class="rounded-lg border border-zinc-200 bg-white p-3.5 dark:border-zinc-800 dark:bg-zinc-900/40"
                    :class="item.key === 'q15' || item.key === 'q16' ? 'sm:col-span-2' : ''"
                >
                    <p class="text-[11px] font-medium text-zinc-500 dark:text-zinc-400">
                        {{ item.number }}. {{ item.label }}
                    </p>

                    <div class="mt-2">
                        <template v-if="!item.filled">
                            <span class="italic text-zinc-400">Tidak diisi</span>
                        </template>

                        <!-- Boolean Ya/Tidak -->
                        <template v-else-if="item.type === 'boolean'">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-[11px] font-semibold"
                                :class="isPositiveAnswer(item.raw)
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'
                                    : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300'"
                            >
                                <CheckCircle2 v-if="isPositiveAnswer(item.raw)" class="h-3.5 w-3.5" />
                                <XCircle v-else class="h-3.5 w-3.5" />
                                {{ item.display }}
                            </span>
                        </template>

                        <!-- Ekspektasi Gaji -->
                        <template v-else-if="item.type === 'currency'">
                            <p class="text-sm font-semibold tabular-nums text-zinc-950 dark:text-white">
                                {{ item.display }}
                            </p>
                        </template>

                        <!-- Skor Keahlian 1-10 -->
                        <template v-else-if="item.type === 'rating'">
                            <div class="flex items-center gap-3">
                                <span class="text-sm font-semibold tabular-nums text-brand-fg">
                                    {{ item.display }}
                                </span>
                                <div v-if="item.score !== null" class="h-2 flex-1 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                    <div
                                        class="h-full rounded-full bg-brand transition-all"
                                        :style="{ width: `${item.score * 10}%` }"
                                    />
                                </div>
                            </div>
                        </template>

                        <!-- Tanggal Mulai Kerja -->
                        <template v-else-if="item.type === 'date'">
                            <span class="inline-flex items-center gap-1.5 font-semibold text-zinc-900 dark:text-zinc-100">
                                <Calendar class="h-3.5 w-3.5 text-brand-fg" />
                                {{ item.display }}
                            </span>
                        </template>

                        <!-- Alamat Domisili -->
                        <template v-else-if="item.type === 'address'">
                            <div class="flex items-start gap-2 text-zinc-900 dark:text-zinc-100">
                                <MapPin class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-fg" />
                                <p class="whitespace-pre-line font-medium leading-relaxed">{{ item.display }}</p>
                            </div>
                        </template>

                        <template v-else>
                            <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ item.display }}</p>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bagian II: Esai Singkat -->
        <div class="space-y-3">
            <h3 class="border-b border-zinc-200 pb-2 text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                Bagian II · Penilaian Karakter & Esai Singkat
            </h3>
            <div class="space-y-3">
                <div
                    v-for="item in questionnaire.essays"
                    :key="item.key"
                    class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900/40"
                >
                    <p class="font-semibold text-zinc-800 dark:text-zinc-200">
                        <span class="mr-1.5 inline-flex h-5 min-w-5 items-center justify-center rounded bg-zinc-100 px-1 font-mono text-[10px] font-semibold text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                            {{ String(item.number).padStart(2, '0') }}
                        </span>
                        {{ item.label }}
                    </p>
                    <div class="mt-2">
                        <template v-if="!item.filled">
                            <span class="italic text-zinc-400">Tidak diisi</span>
                        </template>
                        <template v-else-if="item.type === 'badge'">
                            <span class="inline-flex rounded-md border border-brand/30 bg-brand/10 px-2.5 py-0.5 text-[11px] font-semibold text-brand-fg">
                                {{ item.display }}
                            </span>
                        </template>
                        <template v-else>
                            <p class="whitespace-pre-line leading-relaxed text-zinc-600 dark:text-zinc-300">
                                {{ item.display }}
                            </p>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div
        v-else
        class="rounded-lg border border-dashed border-zinc-300 bg-zinc-50/70 p-8 text-center text-xs text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900/40 dark:text-zinc-400"
    >
        <ClipboardList class="mx-auto mb-2 h-6 w-6 text-zinc-400" />
        <p class="font-medium text-zinc-700 dark:text-zinc-300">{{ emptyMessage }}</p>
        <p class="mt-1 text-[11px] text-zinc-500">
            Lamaran yang dibuat manual oleh admin atau berasal dari data lama mungkin tidak memiliki isian kuesioner.
        </p>
    </div>
</template>

