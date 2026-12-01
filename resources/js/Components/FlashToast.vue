<script setup>
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Check, AlertCircle, X } from 'lucide-vue-next';

const page = usePage();
const visible = ref(false);
const message = ref('');
const type = ref('success');
let timer = null;

function show(msg, kind = 'success') {
    if (!msg) return;
    message.value = msg;
    type.value = kind;
    visible.value = true;
    clearTimeout(timer);
    timer = setTimeout(() => {
        visible.value = false;
    }, 4000);
}

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) show(flash.success, 'success');
        else if (flash?.error) show(flash.error, 'error');
        else if (flash?.status) show(flash.status, 'success');
    },
    { immediate: true, deep: true }
);
</script>

<template>
    <div
        v-if="visible"
        class="fixed bottom-5 right-5 z-50 flex max-w-sm items-center gap-2.5 rounded-lg border px-3.5 py-2.5 text-xs font-medium shadow-lg"
        :class="
            type === 'error'
                ? 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-200'
                : 'border-zinc-200 bg-zinc-900 text-white dark:border-zinc-700 dark:bg-zinc-100 dark:text-zinc-900'
        "
    >
        <AlertCircle v-if="type === 'error'" class="h-4 w-4 shrink-0" />
        <Check v-else class="h-4 w-4 shrink-0 text-brand-fg" />
        <span>{{ message }}</span>
        <button type="button" @click="visible = false" class="ml-1 opacity-60 hover:opacity-100">
            <X class="h-3.5 w-3.5" />
        </button>
    </div>
</template>
