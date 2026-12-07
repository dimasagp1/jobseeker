import axios from 'axios';

export function syncCsrfMeta(token) {
    if (!token || typeof document === 'undefined') return;
    let meta = document.querySelector('meta[name="csrf-token"]');
    if (!meta) {
        meta = document.createElement('meta');
        meta.setAttribute('name', 'csrf-token');
        document.head.appendChild(meta);
    }
    meta.setAttribute('content', token);
}

function getAxiosClient() {
    return window.axios || axios;
}

export async function refreshCsrfToken(refreshUrl = '/seeker/session/refresh-csrf') {
    const client = getAxiosClient();
    const res = await client.get(refreshUrl, {
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'Cache-Control': 'no-cache',
        },
        withCredentials: true,
    });

    const token = res?.data?.csrf_token || '';
    if (token) {
        syncCsrfMeta(token);
    }
    return token;
}

/**
 * Mengirim POST menggunakan axios (cookie XSRF-TOKEN selalu terbaru).
 * Jika tetap terkena HTTP 419 (CSRF token mismatch), otomatis menyegarkan token
 * melalui endpoint refreshCsrfUrl lalu mencoba kirim ulang 1 kali.
 */
export async function postWithCsrfRetry(url, payload, options = {}) {
    const { refreshUrl = '/seeker/session/refresh-csrf' } = options;
    const client = getAxiosClient();

    const makeRequest = (explicitToken = null) => {
        const headers = {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        };
        if (explicitToken) {
            headers['X-CSRF-TOKEN'] = explicitToken;
        }
        return client.post(url, payload, {
            headers,
            withCredentials: true,
        });
    };

    try {
        return await makeRequest();
    } catch (err) {
        const status = err?.response?.status;

        if (status === 419) {
            try {
                const freshToken = await refreshCsrfToken(refreshUrl);
                return await makeRequest(freshToken || null);
            } catch (retryErr) {
                const retryStatus = retryErr?.response?.status;
                if (retryStatus === 401 || retryStatus === 419) {
                    const sessionErr = new Error(
                        'Sesi login Anda telah berakhir, namun seluruh jawaban masih tersimpan aman di browser ini. Silakan muat ulang halaman (atau login kembali di browser yang sama) agar jawaban otomatis dipulihkan dan dikirim.'
                    );
                    sessionErr.code = 'SESSION_EXPIRED';
                    sessionErr.status = retryStatus;
                    throw sessionErr;
                }
                throw retryErr;
            }
        }

        if (status === 401) {
            const sessionErr = new Error(
                'Sesi login Anda telah berakhir, namun seluruh jawaban masih tersimpan aman di browser ini. Silakan muat ulang halaman lalu login kembali di browser yang sama.'
            );
            sessionErr.code = 'SESSION_EXPIRED';
            sessionErr.status = 401;
            throw sessionErr;
        }

        throw err;
    }
}
