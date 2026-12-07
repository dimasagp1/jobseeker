<script setup>
import { Check, Lock } from 'lucide-vue-next';

const props = defineProps({
    currentStep: { type: Number, required: true }, // 1 | 2 | 3
    practiceCompleted: { type: Boolean, default: false },
    isInProgress: { type: Boolean, default: false },
});

const emit = defineEmits(['select']);

const steps = [
    { id: 1, title: 'Panduan & Aturan', subtitle: 'Pahami cara mengerjakan' },
    { id: 2, title: 'Sesi Latihan', subtitle: 'Simulasi tanpa penilaian' },
    { id: 3, title: 'Siap Mulai', subtitle: 'Konfirmasi & mulai tes' },
];

function isStepUnlocked(stepId) {
    if (stepId <= 2) return true;
    return props.practiceCompleted || props.isInProgress;
}

function isStepDone(stepId) {
    if (stepId === 1) return props.currentStep > 1;
    if (stepId === 2) return props.practiceCompleted;
    return false;
}

function handleSelect(stepId) {
    if (!isStepUnlocked(stepId)) return;
    emit('select', stepId);
}
</script>

<template>
    <nav aria-label="Tahapan Persiapan Tes" class="mt-5">
        <ol class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
            <li v-for="step in steps" :key="step.id">
                <button
                    type="button"
                    :disabled="!isStepUnlocked(step.id)"
                    @click="handleSelect(step.id)"
                    class="flex w-full items-center gap-3 rounded-lg border px-3.5 py-2.5 text-left transition"
                    :class="
                        currentStep === step.id
                            ? 'border-brand bg-brand/10 ring-1 ring-brand/25'
                            : isStepDone(step.id)
                                ? 'border-emerald-200 bg-emerald-50/60 hover:border-emerald-300 dark:border-emerald-900/70 dark:bg-emerald-950/25'
                                : isStepUnlocked(step.id)
                                    ? 'border-zinc-200 bg-zinc-50 hover:border-zinc-300 dark:border-zinc-800 dark:bg-zinc-900/70 dark:hover:border-zinc-700'
                                    : 'cursor-not-allowed border-zinc-200/80 bg-zinc-50/50 opacity-60 dark:border-zinc-800/70 dark:bg-zinc-900/40'
                    "
                >
                    <span
                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full font-mono text-[11px] font-bold"
                        :class="
                            currentStep === step.id
                                ? 'bg-brand text-white'
                                : isStepDone(step.id)
                                    ? 'bg-emerald-600 text-white'
                                    : 'border border-zinc-300 bg-white text-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-400'
                        "
                    >
                        <Check v-if="isStepDone(step.id) && currentStep !== step.id" class="h-3.5 w-3.5" />
                        <Lock v-else-if="!isStepUnlocked(step.id)" class="h-3 w-3" />
                        <span v-else>{{ step.id }}</span>
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <p
                                class="truncate text-xs font-semibold"
                                :class="
                                    currentStep === step.id
                                        ? 'text-brand-fg'
                                        : isStepDone(step.id)
                                            ? 'text-emerald-800 dark:text-emerald-300'
                                            : 'text-zinc-800 dark:text-zinc-200'
                                "
                            >
                                {{ step.title }}
                            </p>
                            <span
                                v-if="step.id === 2 && !practiceCompleted && !isInProgress"
                                class="rounded bg-amber-100 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-amber-800 dark:bg-amber-950/70 dark:text-amber-300"
                            >
                                Wajib
                            </span>
                        </div>
                        <p class="truncate text-[10px] text-zinc-500 dark:text-zinc-400">{{ step.subtitle }}</p>
                    </div>
                </button>
            </li>
        </ol>
    </nav>
</template>
