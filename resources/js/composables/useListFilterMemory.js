import { computed, ref, unref } from 'vue';

const STORAGE_PREFIX = 'jobportal:list_return:';

const TRACKED_LISTS = [
    {
        listPath: '/admin/applications',
        childPatterns: [/^\/admin\/applications\/\d+(?:\/.*)?$/],
    },
    {
        listPath: '/admin/assessments',
        childPatterns: [/^\/admin\/applications\/\d+(?:\/.*)?$/],
    },
    {
        listPath: '/admin/jobs',
        childPatterns: [/^\/admin\/jobs\/(?:\d+(?:\/.*)?|create)$/],
    },
    {
        listPath: '/admin/users',
        childPatterns: [
            /^\/admin\/users\/\d+(?:\/.*)?$/,
            /^\/admin\/applications\/\d+(?:\/.*)?$/,
        ],
    },
    {
        listPath: '/jobs',
        childPatterns: [/^\/job\/[^/]+(?:\/.*)?$/],
    },
    {
        listPath: '/seeker/jobs',
        childPatterns: [/^\/seeker\/jobs\/\d+(?:\/.*)?$/],
    },
];

const memoryVersion = ref(0);

function normalizePathname(pathname) {
    if (!pathname) return '/';
    const trimmed = pathname.replace(/\/+$/, '');
    return trimmed || '/';
}

function parseUrlParts(rawUrl) {
    try {
        const origin = typeof window !== 'undefined' ? window.location.origin : 'http://localhost';
        const parsed = new URL(rawUrl, origin);
        return {
            pathname: normalizePathname(parsed.pathname),
            search: parsed.search || '',
        };
    } catch {
        return { pathname: '/', search: '' };
    }
}

function isSafeSavedUrl(url, listPath) {
    if (typeof url !== 'string' || !url || url.startsWith('//')) {
        return false;
    }
    return url === listPath || url.startsWith(`${listPath}?`);
}

function readStorage(listPath) {
    if (typeof window === 'undefined' || !window.sessionStorage) return null;
    try {
        const value = window.sessionStorage.getItem(`${STORAGE_PREFIX}${listPath}`);
        return isSafeSavedUrl(value, listPath) ? value : null;
    } catch {
        return null;
    }
}

function writeStorage(listPath, value) {
    if (typeof window === 'undefined' || !window.sessionStorage) return;
    try {
        if (value) {
            window.sessionStorage.setItem(`${STORAGE_PREFIX}${listPath}`, value);
        } else {
            window.sessionStorage.removeItem(`${STORAGE_PREFIX}${listPath}`);
        }
    } catch {
        // Abaikan jika browser memblokir sessionStorage
    }
}

export function syncListFilterMemory(rawUrl) {
    if (typeof window === 'undefined') return;

    const targetUrl = rawUrl || `${window.location.pathname}${window.location.search}`;
    const { pathname, search } = parseUrlParts(targetUrl);
    const fullRelative = `${pathname}${search}`;

    for (const entry of TRACKED_LISTS) {
        if (pathname === entry.listPath) {
            writeStorage(entry.listPath, fullRelative);
        } else if (entry.childPatterns.some((pattern) => pattern.test(pathname))) {
            // Tetap simpan filter daftar saat berada di halaman detail/edit item
        } else {
            writeStorage(entry.listPath, null);
        }
    }

    memoryVersion.value += 1;
}

export function getListReturnUrl(listPath, fallback) {
    // Akses ref agar computed yang memanggil helper ini otomatis reaktif
    void memoryVersion.value;

    const normalized = normalizePathname(listPath);
    const saved = readStorage(normalized);
    if (saved) {
        return saved;
    }
    return fallback || normalized;
}

export function useListReturnUrl(listPath, fallback) {
    return computed(() => {
        const resolvedPath = unref(listPath);
        const resolvedFallback = unref(fallback) || resolvedPath;
        return getListReturnUrl(resolvedPath, resolvedFallback);
    });
}
