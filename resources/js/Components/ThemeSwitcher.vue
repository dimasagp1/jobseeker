<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { Sun, Moon, Globe, RotateCcw, Check } from 'lucide-vue-next';
import { useTheme } from '@/composables/useTheme';

const {
    PALETTES,
    globalPalette,
    effectiveMode,
    effectivePalette,
    activePaletteObj,
    hasPersonalOverride,
    canManageGlobalTheme,
    isSavingGlobal,
    toggleMode,
    setLocalPalette,
    resetToGlobal,
    applyGlobalTheme,
} = useTheme();

const open = ref(false);
const rootRef = ref(null);

function handleClickOutside(e) {
    if (rootRef.value && !rootRef.value.contains(e.target)) {
        open.value = false;
    }
}

onMounted(() => document.addEventListener('click', handleClickOutside));
onBeforeUnmount(() => document.removeEventListener('click', handleClickOutside));

function handleApplyGlobal() {
    applyGlobalTheme(() => {
        open.value = false;
    });
}
</script>

<template>
    <div ref="rootRef" class="relative flex items-center gap-1">
        <!-- Light/Dark Switch -->
        <button
            type="button"
            @click="toggleMode"
            class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-zinc-200 bg-white text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100"
            :title="effectiveMode === 'dark' ? 'Mode Terang' : 'Mode Gelap'"
        >
            <Sun v-if="effectiveMode === 'dark'" class="h-3.5 w-3.5" />
            <Moon v-else class="h-3.5 w-3.5" />
        </button>

        <!-- Palette Trigger -->
        <button
            type="button"
            @click="open = !open"
            class="inline-flex h-8 items-center gap-2 rounded-md border border-zinc-200 bg-white px-2.5 text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800"
            title="Warna Aksen"
        >
            <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: activePaletteObj.hex }" />
            <span class="hidden sm:inline">{{ activePaletteObj.name }}</span>
        </button>

        <!-- Clean Popover -->
        <div
            v-if="open"
            class="absolute right-0 top-10 z-50 w-64 rounded-lg border border-zinc-200 bg-white p-3 shadow-lg dark:border-zinc-800 dark:bg-zinc-950"
        >
            <div class="mb-2.5 flex items-center justify-between border-b border-zinc-100 pb-2 dark:border-zinc-800">
                <span class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">Aksen Warna</span>
                <span class="text-[11px] text-zinc-500">Default: {{ globalPalette }}</span>
            </div>

            <div class="grid grid-cols-2 gap-1.5">
                <button
                    v-for="p in PALETTES"
                    :key="p.id"
                    type="button"
                    @click="setLocalPalette(p.id)"
                    class="flex items-center justify-between rounded-md border px-2 py-1.5 text-xs transition"
                    :class="
                        effectivePalette === p.id
                            ? 'border-brand bg-zinc-50 font-semibold text-zinc-900 dark:bg-zinc-900 dark:text-white'
                            : 'border-zinc-200 text-zinc-600 hover:bg-zinc-50 dark:border-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-900'
                    "
                >
                    <span class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: p.hex }" />
                        <span>{{ p.name }}</span>
                    </span>
                    <Check v-if="effectivePalette === p.id" class="h-3 w-3 text-brand-fg" />
                </button>
            </div>

            <p class="mt-2.5 text-[11px] leading-relaxed text-zinc-500 dark:text-zinc-400">
                <template v-if="canManageGlobalTheme">
                    Tersimpan lokal. Sebagai Admin/Superadmin, Anda bisa menerapkan sebagai default semua pengguna.
                </template>
                <template v-else>
                    Disimpan lokal di browser ini dan tidak mengubah tampilan pengguna lain.
                </template>
            </p>

            <div v-if="canManageGlobalTheme || hasPersonalOverride" class="mt-2.5 space-y-1.5 border-t border-zinc-100 pt-2.5 dark:border-zinc-800">
                <button
                    v-if="canManageGlobalTheme"
                    type="button"
                    :disabled="isSavingGlobal"
                    @click="handleApplyGlobal"
                    class="flex w-full items-center justify-center gap-1.5 rounded-md bg-brand px-2.5 py-1.5 text-xs font-medium text-white transition hover:bg-brand-hover disabled:opacity-60"
                >
                    <Globe class="h-3.5 w-3.5" />
                    <span>{{ isSavingGlobal ? 'Menyimpan...' : 'Simpan Default Global' }}</span>
                </button>

                <button
                    v-if="hasPersonalOverride"
                    type="button"
                    @click="resetToGlobal"
                    class="flex w-full items-center justify-center gap-1.5 rounded-md border border-zinc-200 px-2.5 py-1.5 text-xs font-medium text-zinc-600 transition hover:bg-zinc-50 dark:border-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-900"
                >
                    <RotateCcw class="h-3 w-3" />
                    <span>Ikuti Default Portal</span>
                </button>
            </div>
        </div>
    </div>
</template>
