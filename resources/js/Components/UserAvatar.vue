<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    src: { type: String, default: null },
    name: { type: String, default: 'U' },
    size: { type: String, default: 'md' }, // xs | sm | md | lg | xl
    rounded: { type: String, default: 'full' }, // full | md | lg
});

const failed = ref(false);
watch(() => props.src, () => {
    failed.value = false;
});

const sizeClass = {
    xs: 'h-5 w-5 text-[10px]',
    sm: 'h-8 w-8 text-xs',
    md: 'h-10 w-10 text-sm',
    lg: 'h-14 w-14 text-lg',
    xl: 'h-20 w-20 text-2xl',
};

const roundClass = {
    full: 'rounded-full',
    md: 'rounded-md',
    lg: 'rounded-lg',
};
</script>

<template>
    <div
        class="relative inline-flex shrink-0 items-center justify-center overflow-hidden border border-zinc-200 bg-zinc-100 font-bold text-white dark:border-zinc-700 dark:bg-zinc-800"
        :class="[sizeClass[size] || sizeClass.md, roundClass[rounded] || roundClass.full]"
    >
        <img
            v-if="src && !failed"
            :src="src"
            :alt="name"
            @error="failed = true"
            class="h-full w-full object-cover"
        />
        <span v-else class="flex h-full w-full items-center justify-center bg-brand uppercase text-white">
            {{ (name || 'U').trim().charAt(0).toUpperCase() }}
        </span>
    </div>
</template>
