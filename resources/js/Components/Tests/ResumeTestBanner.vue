<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { Link } from '@inertiajs/vue3';
import { AlertTriangle, ArrowRight, Clock } from 'lucide-vue-next';

const props = defineProps({
    startUrl: { type: String, required: true },
    remainingSeconds: { type: Number, default: null },
    testLabel: { type: String, default: 'Tes' },
});

const secondsLeft = ref(
    typeof props.remainingSeconds === 'number' ? Math.max(0, Math.floor(props.remainingSeconds)) : null
);
let timerId = null;

const formattedTime = computed(() => {
    if (secondsLeft.value === null) return null;
    const mins = Math.floor(secondsLeft.value / 60);
    const secs = secondsLeft.value % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

onMounted(() => {
    if (secondsLeft.value !== null && secondsLeft.value > 0) {
        timerId = setInterval(() => {
            if (secondsLeft.value > 0) {
                secondsLeft.value -= 1;
            } else if (timerId) {
                clearInterval(timerId);
            }
        }, 1000);
    }
});

onBeforeUnmount(() => {
    if (timerId) clearInterval(timerId);
});
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 p-4 text-xs text-amber-950 dark:border-amber-800/80 dark:bg-amber-950/40 dark:text-amber-100">
        <div class="flex items-start gap-2.5">
            <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
            <div class="space-y-1">
                <p class="font-semibold">Sesi {{ testLabel }} Anda Sedang Berjalan</p>
                <p class="leading-relaxed opacity-90">
                    Anda sudah pernah memulai tes ini sebelumnya. Anda dapat langsung melanjutkan pengerjaan tanpa mengulang sesi latihan.
                </p>
                <p v-if="formattedTime !== null" class="inline-flex items-center gap-1.5 font-mono text-[11px] font-bold text-amber-800 dark:text-amber-300">
                    <Clock class="h-3.5 w-3.5" />
                    <span>Sisa waktu berjalan: {{ formattedTime }}</span>
                </p>
            </div>
        </div>

        <Link
            :href="startUrl"
            class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-md bg-brand px-4 font-semibold text-white transition hover:bg-brand-hover"
        >
            <span>Lanjutkan Tes Sekarang</span>
            <ArrowRight class="h-3.5 w-3.5" />
        </Link>
    </div>
</template>
