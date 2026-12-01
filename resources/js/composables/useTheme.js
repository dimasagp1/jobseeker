import { ref, computed, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

export const PALETTES = [
    { id: 'emerald', name: 'Forest',  hex: '#047857' },
    { id: 'indigo',  name: 'Cobalt',  hex: '#3730a3' },
    { id: 'ocean',   name: 'Ocean',   hex: '#0369a1' },
    { id: 'violet',  name: 'Plum',    hex: '#6d28d9' },
    { id: 'amber',   name: 'Ochre',   hex: '#b45309' },
    { id: 'rose',    name: 'Crimson', hex: '#be123c' },
];

const MODE_KEY = 'jobportal.theme.mode';
const PALETTE_KEY = 'jobportal.theme.palette';
const ALLOWED_PALETTES = PALETTES.map((p) => p.id);

const localMode = ref(
    typeof window !== 'undefined' ? localStorage.getItem(MODE_KEY) : null
);
const localPalette = ref(
    typeof window !== 'undefined' ? localStorage.getItem(PALETTE_KEY) : null
);
const isSavingGlobal = ref(false);

function applyDomTheme(mode, palette) {
    if (typeof document === 'undefined') return;
    document.documentElement.setAttribute('data-theme', mode === 'dark' ? 'dark' : 'light');
    document.documentElement.setAttribute(
        'data-palette',
        ALLOWED_PALETTES.includes(palette) ? palette : 'emerald'
    );
}

export function useTheme() {
    const page = usePage();

    const globalMode = computed(() => page.props.siteSettings?.default_theme_mode || 'light');
    const globalPalette = computed(() => page.props.siteSettings?.theme_palette || 'emerald');
    const canManageGlobalTheme = computed(() => Boolean(page.props.auth?.user?.is_staff));

    const effectiveMode = computed(() =>
        localMode.value === 'dark' || localMode.value === 'light'
            ? localMode.value
            : globalMode.value
    );

    const effectivePalette = computed(() =>
        ALLOWED_PALETTES.includes(localPalette.value)
            ? localPalette.value
            : globalPalette.value
    );

    const hasPersonalOverride = computed(
        () => Boolean(localMode.value || localPalette.value)
    );

    const activePaletteObj = computed(
        () => PALETTES.find((p) => p.id === effectivePalette.value) || PALETTES[0]
    );

    watch(
        [effectiveMode, effectivePalette],
        ([mode, palette]) => applyDomTheme(mode, palette),
        { immediate: true }
    );

    function setLocalMode(mode) {
        const next = mode === 'dark' ? 'dark' : 'light';
        localMode.value = next;
        localStorage.setItem(MODE_KEY, next);
    }

    function toggleMode() {
        setLocalMode(effectiveMode.value === 'dark' ? 'light' : 'dark');
    }

    function setLocalPalette(paletteId) {
        if (!ALLOWED_PALETTES.includes(paletteId)) return;
        localPalette.value = paletteId;
        localStorage.setItem(PALETTE_KEY, paletteId);
    }

    function resetToGlobal() {
        localMode.value = null;
        localPalette.value = null;
        localStorage.removeItem(MODE_KEY);
        localStorage.removeItem(PALETTE_KEY);
    }

    function applyGlobalTheme(onSuccess) {
        if (!canManageGlobalTheme.value || isSavingGlobal.value) return;
        isSavingGlobal.value = true;

        router.post(
            '/admin/theme',
            {
                theme_palette: effectivePalette.value,
                default_theme_mode: effectiveMode.value,
            },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    resetToGlobal();
                    if (typeof onSuccess === 'function') onSuccess();
                },
                onFinish: () => {
                    isSavingGlobal.value = false;
                },
            }
        );
    }

    return {
        PALETTES,
        globalMode,
        globalPalette,
        effectiveMode,
        effectivePalette,
        activePaletteObj,
        hasPersonalOverride,
        canManageGlobalTheme,
        isSavingGlobal,
        setLocalMode,
        toggleMode,
        setLocalPalette,
        resetToGlobal,
        applyGlobalTheme,
    };
}
