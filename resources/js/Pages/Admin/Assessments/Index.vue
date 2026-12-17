<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Check,
    Clock,
    Copy,
    Eye,
    KeyRound,
    Lock,
    Pencil,
    Plus,
    RefreshCw,
    RotateCcw,
    Search,
    Trash2,
    Unlock,
    UserPlus,
    Users,
    X,
} from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import { copyToClipboard } from '@/composables/useClipboard';

const props = defineProps({
    assessments: { type: Object, required: true },
    metrics: { type: Object, default: () => ({ total: 0, open: 0, completed: 0, locked: 0 }) },
    existingUsers: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    createdCredentials: { type: Object, default: null },
});

const MODULE_OPTIONS = [
    { key: 'kraepelin', label: 'Kraepelin', short: 'KRA' },
    { key: 'disc', label: 'DISC', short: 'DISC' },
    { key: 'msdt', label: 'MSDT', short: 'MSDT' },
    { key: 'papi', label: 'PAPI Kostick', short: 'PAPI' },
];

const search = ref(String(props.filters.search ?? ''));
const stateFilter = ref(String(props.filters.state ?? ''));

watch(
    () => props.filters,
    (f) => {
        search.value = String(f?.search ?? '');
        stateFilter.value = String(f?.state ?? '');
    },
    { deep: true }
);

// Credential banner state (from flash when new employee account is created)
const credentialBox = ref(props.createdCredentials);
const copiedType = ref('');

watch(
    () => props.createdCredentials,
    (val) => {
        if (val) {
            credentialBox.value = val;
            copiedType.value = '';
        }
    }
);

function buildWhatsappMessage(cred) {
    const moduleLabels = (cred.modules || [])
        .map((k) => MODULE_OPTIONS.find((m) => m.key === k)?.label || k.toUpperCase())
        .join(', ');

    const lines = [
        `Halo ${cred.name},`,
        `Akses Psikotes Internal untuk "${cred.assessment_title}" telah dibuka.`,
        '',
        `Link Login: ${cred.login_url}`,
        `Email: ${cred.email}`,
        `Password: ${cred.password}`,
        `Modul Tes: ${moduleLabels}`,
    ];
    if (cred.expires_formatted) {
        lines.push(`Batas Waktu: ${cred.expires_formatted}`);
    }
    lines.push('', 'Setelah login, silakan buka menu "Psikotes" untuk mulai mengerjakan. Terima kasih.');
    return lines.join('\n');
}

async function copyText(text, type) {
    const ok = await copyToClipboard(text);
    if (ok) {
        copiedType.value = type;
        setTimeout(() => {
            if (copiedType.value === type) copiedType.value = '';
        }, 2200);
    }
}

function applyFilter() {
    router.get(
        '/admin/assessments',
        {
            search: search.value || undefined,
            state: stateFilter.value || undefined,
        },
        { preserveState: true, replace: true }
    );
}

// Drawer Create / Edit
const drawerOpen = ref(false);
const editingItem = ref(null);
const userSearch = ref('');

const form = useForm({
    mode: 'existing',
    user_id: '',
    name: '',
    email: '',
    password: '',
    phone: '',
    current_job: '',
    is_internal_employee: true,
    assessment_title: '',
    required_tests: ['kraepelin', 'disc', 'msdt', 'papi'],
    test_expires_at: '',
    test_access_enabled: true,
    notes: '',
});

watch(
    () => form.mode,
    (mode) => {
        if (editingItem.value) return;
        if (mode === 'new') {
            form.is_internal_employee = true;
        } else {
            const matched = props.existingUsers.find((u) => String(u.id) === String(form.user_id));
            form.is_internal_employee = matched ? Boolean(matched.is_internal_employee) : false;
        }
    }
);

watch(
    () => form.user_id,
    (uid) => {
        if (editingItem.value || form.mode !== 'existing') return;
        const matched = props.existingUsers.find((u) => String(u.id) === String(uid));
        form.is_internal_employee = matched ? Boolean(matched.is_internal_employee) : false;
    }
);

function generatePassword() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    let pwd = '';
    for (let i = 0; i < 8; i++) {
        pwd += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    form.password = pwd;
}

function openCreate(defaultMode = 'existing') {
    editingItem.value = null;
    userSearch.value = '';
    form.reset();
    form.clearErrors();
    form.mode = defaultMode;
    form.is_internal_employee = defaultMode === 'new';
    form.required_tests = ['kraepelin', 'disc', 'msdt', 'papi'];
    form.test_access_enabled = true;
    generatePassword();
    drawerOpen.value = true;
}

function openEdit(item) {
    editingItem.value = item;
    form.clearErrors();
    form.assessment_title = item.assessment_title;
    form.required_tests = [...(item.required_tests || ['kraepelin', 'disc', 'msdt', 'papi'])];
    form.test_expires_at = item.test_expires_at || '';
    form.test_access_enabled = Boolean(item.test_access_enabled);
    form.notes = item.notes || '';
    drawerOpen.value = true;
}

function toggleModule(key) {
    const idx = form.required_tests.indexOf(key);
    if (idx === -1) {
        form.required_tests.push(key);
    } else if (form.required_tests.length > 1) {
        form.required_tests.splice(idx, 1);
    }
}

function submitDrawer() {
    if (editingItem.value) {
        form.put(`/admin/assessments/${editingItem.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                drawerOpen.value = false;
            },
        });
    } else {
        form.post('/admin/assessments', {
            preserveScroll: true,
            onSuccess: () => {
                drawerOpen.value = false;
            },
        });
    }
}

function toggleAccess(item) {
    router.post(`/admin/assessments/${item.id}/toggle-access`, {}, { preserveScroll: true });
}

// Reset Modal
const resetModalItem = ref(null);
const resetForm = useForm({
    modules: [],
});

function openResetModal(item) {
    resetModalItem.value = item;
    resetForm.clearErrors();
    resetForm.modules = [...(item.required_tests || ['kraepelin', 'disc', 'msdt', 'papi'])];
}

function toggleResetModule(key) {
    const idx = resetForm.modules.indexOf(key);
    if (idx === -1) {
        resetForm.modules.push(key);
    } else {
        resetForm.modules.splice(idx, 1);
    }
}

function submitReset() {
    if (!resetModalItem.value || resetForm.modules.length === 0) return;
    resetForm.post(`/admin/assessments/${resetModalItem.value.id}/reset-tests`, {
        preserveScroll: true,
        onSuccess: () => {
            resetModalItem.value = null;
        },
    });
}

function removeAssessment(item) {
    if (confirm(`Hapus sesi psikotes "${item.assessment_title}" milik ${item.employee_name}? Seluruh hasil tes pada sesi ini ikut terhapus.`)) {
        router.delete(`/admin/assessments/${item.id}`, { preserveScroll: true });
    }
}

function accessBadge(item) {
    if (item.status === 'test_completed') {
        return {
            label: 'Selesai',
            cls: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300',
        };
    }
    if (!item.test_access_enabled) {
        return {
            label: 'Dikunci',
            cls: 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300',
        };
    }
    if (item.is_expired) {
        return {
            label: 'Kedaluwarsa',
            cls: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-300',
        };
    }
    return {
        label: item.status === 'test_in_progress' ? 'Sedang Tes' : 'Akses Dibuka',
        cls: 'border-brand/30 bg-brand/10 text-brand-fg',
    };
}

function filteredExistingUsers() {
    const q = userSearch.value.trim().toLowerCase();
    if (!q) return props.existingUsers;
    return props.existingUsers.filter(
        (u) => u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q)
    );
}
</script>

<template>
    <Head title="Psikotes Karyawan" />
    <WorkspaceLayout title="Psikotes Karyawan">
        <div class="mx-auto max-w-6xl space-y-5 text-xs">
            <!-- Header -->
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">
                        Kendali Psikotes Karyawan Internal
                    </h2>
                    <p class="mt-0.5 text-xs text-zinc-500">
                        Buka, kunci, atur modul, batas waktu, dan reset sesi psikotes untuk karyawan lama tanpa melalui proses lamaran lowongan.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="openCreate('new')"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-zinc-200 bg-white px-3 font-medium text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                    >
                        <UserPlus class="h-3.5 w-3.5" />
                        <span>Tambah Karyawan + Psikotes</span>
                    </button>
                    <button
                        type="button"
                        @click="openCreate('existing')"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md bg-brand px-3.5 font-semibold text-white transition hover:bg-brand-hover"
                    >
                        <Plus class="h-3.5 w-3.5" />
                        <span>Buka Akses Psikotes</span>
                    </button>
                </div>
            </div>

            <!-- Kotak Info Kredensial Akun Baru (Siap Bagikan via WhatsApp) -->
            <div
                v-if="credentialBox"
                class="rounded-lg border border-emerald-300 bg-emerald-50/80 p-4 text-emerald-950 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-100"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-emerald-600 text-white">
                            <KeyRound class="h-4 w-4" />
                        </span>
                        <div>
                            <p class="text-sm font-semibold">Akun Karyawan &amp; Akses Psikotes Siap Dibagikan</p>
                            <p class="mt-0.5 text-[11px] text-emerald-800 dark:text-emerald-300">
                                Simpan atau bagikan kredensial ini via WhatsApp sekarang. Demi keamanan, password tidak ditampilkan lagi setelah halaman dimuat ulang.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="credentialBox = null"
                        class="rounded p-1 text-emerald-700 hover:bg-emerald-200/60 dark:text-emerald-300 dark:hover:bg-emerald-900"
                        title="Tutup"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <dl class="mt-3 grid grid-cols-1 gap-2 rounded-md border border-emerald-200 bg-white/90 p-3 dark:border-emerald-900 dark:bg-zinc-950/80 sm:grid-cols-4">
                    <div>
                        <dt class="text-[10px] uppercase tracking-wider text-zinc-500">Nama Karyawan</dt>
                        <dd class="mt-0.5 font-semibold text-zinc-900 dark:text-white">{{ credentialBox.name }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] uppercase tracking-wider text-zinc-500">Email Login</dt>
                        <dd class="mt-0.5 font-mono font-semibold text-zinc-900 dark:text-white">{{ credentialBox.email }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] uppercase tracking-wider text-zinc-500">Password Awal</dt>
                        <dd class="mt-0.5 font-mono font-semibold text-emerald-700 dark:text-emerald-300">{{ credentialBox.password }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] uppercase tracking-wider text-zinc-500">Link Login</dt>
                        <dd class="mt-0.5 truncate font-mono text-[11px] text-zinc-700 dark:text-zinc-300">{{ credentialBox.login_url }}</dd>
                    </div>
                </dl>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="copyText(buildWhatsappMessage(credentialBox), 'wa')"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md bg-emerald-600 px-3.5 font-semibold text-white transition hover:bg-emerald-700"
                    >
                        <Check v-if="copiedType === 'wa'" class="h-3.5 w-3.5" />
                        <Copy v-else class="h-3.5 w-3.5" />
                        <span>{{ copiedType === 'wa' ? 'Pesan WhatsApp Tersalin!' : 'Salin Pesan WhatsApp' }}</span>
                    </button>
                    <button
                        type="button"
                        @click="copyText(`Email: ${credentialBox.email}\nPassword: ${credentialBox.password}\nLogin: ${credentialBox.login_url}`, 'cred')"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-emerald-300 bg-white px-3 font-medium text-emerald-900 transition hover:bg-emerald-100 dark:border-emerald-800 dark:bg-zinc-950 dark:text-emerald-200 dark:hover:bg-emerald-950"
                    >
                        <Check v-if="copiedType === 'cred'" class="h-3.5 w-3.5" />
                        <Copy v-else class="h-3.5 w-3.5" />
                        <span>{{ copiedType === 'cred' ? 'Kredensial Tersalin!' : 'Salin Email & Password' }}</span>
                    </button>
                </div>
            </div>

            <!-- KPI Strip -->
            <dl class="grid grid-cols-2 divide-y divide-zinc-200 overflow-hidden rounded-lg border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950 lg:grid-cols-4 lg:divide-x lg:divide-y-0">
                <div class="p-4">
                    <dt class="text-zinc-500">Total Sesi Karyawan</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums text-zinc-950 dark:text-white">{{ metrics.total }}</dd>
                </div>
                <div class="p-4">
                    <dt class="text-zinc-500">Akses Sedang Terbuka</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums text-brand-fg">{{ metrics.open }}</dd>
                </div>
                <div class="p-4">
                    <dt class="text-zinc-500">Tes Selesai</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">{{ metrics.completed }}</dd>
                </div>
                <div class="p-4">
                    <dt class="text-zinc-500">Akses Dikunci</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums text-rose-600 dark:text-rose-400">{{ metrics.locked }}</dd>
                </div>
            </dl>

            <!-- Filters -->
            <form @submit.prevent="applyFilter" class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                <div class="relative">
                    <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-zinc-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari nama karyawan, email, atau judul asesmen..."
                        class="h-8 w-full rounded-md border-zinc-300 bg-white pl-8 text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                    />
                </div>
                <select
                    v-model="stateFilter"
                    @change="applyFilter"
                    class="h-8 rounded-md border-zinc-300 bg-white text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                >
                    <option value="">Semua Status Akses</option>
                    <option value="open">Akses Terbuka</option>
                    <option value="locked">Dikunci Admin</option>
                    <option value="completed">Tes Selesai</option>
                    <option value="expired">Kedaluwarsa</option>
                </select>
                <button type="submit" class="h-8 rounded-md bg-brand text-xs font-medium text-white hover:bg-brand-hover">
                    Terapkan Filter
                </button>
            </form>

            <!-- Table -->
            <div class="overflow-x-auto rounded-lg border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900/60">
                        <tr>
                            <th class="px-4 py-2.5">Karyawan</th>
                            <th class="px-4 py-2.5">Tujuan Asesmen &amp; Batas Waktu</th>
                            <th class="px-4 py-2.5">Modul Psikotes</th>
                            <th class="px-4 py-2.5">Status Akses</th>
                            <th class="px-4 py-2.5 text-right">Kendali &amp; Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        <tr v-for="item in assessments.data" :key="item.id" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-900/50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <UserAvatar :src="item.employee_avatar_url" :name="item.employee_name" size="sm" />
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <p class="truncate font-semibold text-zinc-900 dark:text-zinc-100">{{ item.employee_name }}</p>
                                            <span
                                                v-if="item.is_internal_employee"
                                                class="rounded border border-brand/30 bg-brand/10 px-1.5 py-0.5 text-[10px] font-semibold text-brand-fg"
                                            >
                                                Internal
                                            </span>
                                        </div>
                                        <p class="truncate text-[11px] text-zinc-500">{{ item.employee_email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ item.assessment_title }}</p>
                                <p
                                    v-if="item.test_expires_formatted"
                                    class="mt-0.5 inline-flex items-center gap-1 text-[11px]"
                                    :class="item.is_expired && item.status !== 'test_completed' ? 'font-medium text-amber-600 dark:text-amber-400' : 'text-zinc-500'"
                                >
                                    <Clock class="h-3 w-3" />
                                    <span>Batas: {{ item.test_expires_formatted }}</span>
                                </p>
                                <p v-else class="mt-0.5 text-[11px] text-zinc-400">Tanpa batas waktu · Dibuat {{ item.created_formatted }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1">
                                    <span
                                        v-for="mod in MODULE_OPTIONS.filter((m) => item.required_tests.includes(m.key))"
                                        :key="mod.key"
                                        class="rounded border px-1.5 py-0.5 text-[10px] font-semibold uppercase"
                                        :class="item.tests[mod.key]
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            : 'border-zinc-200 text-zinc-400 dark:border-zinc-800'"
                                    >
                                        {{ mod.short }}
                                    </span>
                                    <span class="ml-1 text-[10px] tabular-nums text-zinc-500">
                                        ({{ item.completed_count }}/{{ item.total_required }})
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-semibold"
                                    :class="accessBadge(item).cls"
                                >
                                    {{ accessBadge(item).label }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <button
                                        type="button"
                                        @click="toggleAccess(item)"
                                        class="inline-flex h-7 items-center gap-1 rounded-md border px-2 text-[11px] font-medium transition"
                                        :class="item.test_access_enabled
                                            ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300'
                                            : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300'"
                                        :title="item.test_access_enabled ? 'Kunci Akses Psikotes' : 'Buka Akses Psikotes'"
                                    >
                                        <Lock v-if="item.test_access_enabled" class="h-3 w-3" />
                                        <Unlock v-else class="h-3 w-3" />
                                        <span>{{ item.test_access_enabled ? 'Kunci' : 'Buka' }}</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="openEdit(item)"
                                        class="rounded p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:hover:bg-zinc-800 dark:hover:text-zinc-100"
                                        title="Atur Modul & Batas Waktu"
                                    >
                                        <Pencil class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        @click="openResetModal(item)"
                                        class="rounded p-1.5 text-zinc-500 hover:bg-amber-50 hover:text-amber-600 dark:hover:bg-amber-950/50 dark:hover:text-amber-300"
                                        title="Reset / Tes Ulang Modul"
                                    >
                                        <RotateCcw class="h-3.5 w-3.5" />
                                    </button>
                                    <Link
                                        :href="`/admin/applications/${item.id}`"
                                        class="inline-flex h-7 items-center gap-1 rounded-md border border-zinc-200 px-2.5 font-medium hover:bg-zinc-100 dark:border-zinc-800 dark:hover:bg-zinc-800"
                                        title="Review Hasil Psikotes & PDF"
                                    >
                                        <Eye class="h-3.5 w-3.5" /> Hasil
                                    </Link>
                                    <button
                                        type="button"
                                        @click="removeAssessment(item)"
                                        class="rounded p-1.5 text-zinc-400 hover:text-rose-600"
                                        title="Hapus Sesi"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!assessments.data?.length">
                            <td colspan="5" class="px-4 py-10 text-center text-zinc-500">
                                Belum ada sesi psikotes karyawan internal. Klik <strong>Buka Akses Psikotes</strong> untuk memulai.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Centered Popup Modal: Buka Akses / Edit Sesi -->
        <ModalDialog
            :open="drawerOpen"
            :title="editingItem ? 'Edit Sesi Psikotes Karyawan' : 'Buka Akses Psikotes Karyawan'"
            :subtitle="editingItem ? editingItem.employee_name : 'Pilih akun terdaftar atau buat akun karyawan baru sekaligus.'"
            max-width="max-w-lg"
            @close="drawerOpen = false"
        >
            <form @submit.prevent="submitDrawer" class="flex min-h-0 flex-1 flex-col overflow-hidden text-xs">
                <div class="flex-1 space-y-4 overflow-y-auto p-5">
                    <!-- Mode Switcher (Create only) -->
                    <div v-if="!editingItem" class="grid grid-cols-2 gap-1 rounded-md border border-zinc-200 bg-zinc-50 p-1 dark:border-zinc-800 dark:bg-zinc-900">
                        <button
                            type="button"
                            @click="form.mode = 'existing'"
                            class="inline-flex h-8 items-center justify-center gap-1.5 rounded font-medium transition"
                            :class="form.mode === 'existing' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-800 dark:text-white' : 'text-zinc-500'"
                        >
                            <Users class="h-3.5 w-3.5" /> Akun Terdaftar
                        </button>
                        <button
                            type="button"
                            @click="form.mode = 'new'"
                            class="inline-flex h-8 items-center justify-center gap-1.5 rounded font-medium transition"
                            :class="form.mode === 'new' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-800 dark:text-white' : 'text-zinc-500'"
                        >
                            <UserPlus class="h-3.5 w-3.5" /> Tambah Baru
                        </button>
                    </div>

                    <!-- Mode: Existing Account -->
                    <div v-if="!editingItem && form.mode === 'existing'" class="space-y-2">
                        <label class="block font-medium text-zinc-700 dark:text-zinc-300">Pilih Akun Karyawan</label>
                        <input
                            v-model="userSearch"
                            type="text"
                            placeholder="Filter nama / email akun..."
                            class="h-8 w-full rounded-md border-zinc-300 bg-white px-2.5 text-xs dark:border-zinc-700 dark:bg-zinc-900"
                        />
                        <select
                            v-model="form.user_id"
                            required
                            class="h-9 w-full rounded-md border-zinc-300 bg-white px-2.5 text-xs dark:border-zinc-700 dark:bg-zinc-900"
                        >
                            <option value="">-- Pilih Karyawan --</option>
                            <option v-for="u in filteredExistingUsers()" :key="u.id" :value="u.id">
                                {{ u.name }} ({{ u.email }})<template v-if="u.current_job"> · {{ u.current_job }}</template>
                            </option>
                        </select>
                        <p v-if="form.errors.user_id" class="text-[11px] font-medium text-rose-600">{{ form.errors.user_id }}</p>
                    </div>

                    <!-- Mode: New Employee Account -->
                    <div v-if="!editingItem && form.mode === 'new'" class="space-y-3 rounded-md border border-zinc-200 bg-zinc-50/70 p-3.5 dark:border-zinc-800 dark:bg-zinc-900/50">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Data Akun Karyawan Baru</p>
                        <div>
                            <label class="mb-1 block font-medium">Nama Lengkap</label>
                            <input v-model="form.name" type="text" required placeholder="Contoh: Budi Santoso" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950" />
                            <p v-if="form.errors.name" class="mt-1 text-[11px] text-rose-600">{{ form.errors.name }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block font-medium">Email Login</label>
                            <input v-model="form.email" type="email" required placeholder="budi@perusahaan.co.id" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950" />
                            <p v-if="form.errors.email" class="mt-1 text-[11px] text-rose-600">{{ form.errors.email }}</p>
                        </div>
                        <div>
                            <div class="mb-1 flex items-center justify-between">
                                <label class="font-medium">Password Awal</label>
                                <button type="button" @click="generatePassword" class="inline-flex items-center gap-1 text-[11px] font-medium text-brand-fg hover:underline">
                                    <RefreshCw class="h-3 w-3" /> Generate
                                </button>
                            </div>
                            <input v-model="form.password" type="text" required minlength="6" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950" />
                            <p v-if="form.errors.password" class="mt-1 text-[11px] text-rose-600">{{ form.errors.password }}</p>
                        </div>
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block font-medium">No. WhatsApp (Opsional)</label>
                                <input v-model="form.phone" type="text" placeholder="0812..." class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950" />
                            </div>
                            <div>
                                <label class="mb-1 block font-medium">Jabatan / Divisi (Opsional)</label>
                                <input v-model="form.current_job" type="text" placeholder="Contoh: Operator QC" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950" />
                            </div>
                        </div>
                    </div>

                    <!-- Shared Assessment Configuration -->
                    <div class="space-y-3 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                        <div>
                            <label class="mb-1 block font-medium">Judul / Tujuan Asesmen</label>
                            <input
                                v-model="form.assessment_title"
                                type="text"
                                required
                                placeholder="Contoh: Evaluasi Karyawan Lama 2026 / Promosi Supervisor"
                                class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900"
                            />
                            <p v-if="form.errors.assessment_title" class="mt-1 text-[11px] text-rose-600">{{ form.errors.assessment_title }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block font-medium">Modul Psikotes yang Diizinkan</label>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    v-for="mod in MODULE_OPTIONS"
                                    :key="mod.key"
                                    type="button"
                                    @click="toggleModule(mod.key)"
                                    class="flex items-center justify-between rounded-md border px-3 py-2 text-left font-medium transition"
                                    :class="form.required_tests.includes(mod.key)
                                        ? 'border-brand bg-brand/10 text-brand-fg'
                                        : 'border-zinc-200 bg-white text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900'"
                                >
                                    <span>{{ mod.label }}</span>
                                    <Check v-if="form.required_tests.includes(mod.key)" class="h-3.5 w-3.5" />
                                </button>
                            </div>
                            <p v-if="form.errors.required_tests" class="mt-1 text-[11px] text-rose-600">{{ form.errors.required_tests }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block font-medium">Batas Waktu Pengerjaan (Opsional)</label>
                            <input
                                v-model="form.test_expires_at"
                                type="datetime-local"
                                class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900"
                            />
                            <p class="mt-1 text-[11px] text-zinc-500">Kosongkan bila tidak dibatasi waktu. Setelah melewati batas, akses tes otomatis tertutup.</p>
                        </div>

                        <div>
                            <label class="mb-1 block font-medium">Catatan HR (Opsional)</label>
                            <textarea
                                v-model="form.notes"
                                rows="2"
                                placeholder="Instruksi khusus untuk karyawan atau catatan evaluasi internal..."
                                class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-xs dark:border-zinc-700 dark:bg-zinc-900"
                            />
                        </div>

                        <label class="flex items-center justify-between rounded-md border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 dark:border-zinc-800 dark:bg-zinc-900">
                            <div>
                                <p class="font-semibold text-zinc-900 dark:text-zinc-100">Izinkan Akses Psikotes Sekarang</p>
                                <p class="text-[11px] text-zinc-500">Nonaktifkan jika ingin menyiapkan sesi dulu sebelum dibuka.</p>
                            </div>
                            <input v-model="form.test_access_enabled" type="checkbox" class="rounded border-zinc-300 text-brand focus:ring-brand" />
                        </label>

                        <label v-if="!editingItem" class="flex items-center justify-between rounded-md border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="pr-3">
                                <p class="font-semibold text-zinc-900 dark:text-zinc-100">Tandai sebagai Karyawan Internal</p>
                                <p class="text-[11px] text-zinc-500">Sembunyikan menu Lowongan, Lamaran &amp; Tersimpan serta tampilkan Dashboard khusus Karyawan.</p>
                            </div>
                            <input v-model="form.is_internal_employee" type="checkbox" class="rounded border-zinc-300 text-brand focus:ring-brand" />
                        </label>
                    </div>
                </div>

                <div class="flex shrink-0 justify-end gap-2 border-t border-zinc-200 bg-zinc-50/70 px-5 py-3.5 dark:border-zinc-800 dark:bg-zinc-900/50">
                    <button type="button" @click="drawerOpen = false" class="h-9 rounded-md border border-zinc-200 bg-white px-4 font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950">
                        Batal
                    </button>
                    <button type="submit" :disabled="form.processing" class="h-9 rounded-md bg-brand px-4 font-semibold text-white hover:bg-brand-hover disabled:opacity-60">
                        {{ form.processing ? 'Menyimpan...' : editingItem ? 'Simpan Perubahan' : 'Simpan & Buka Akses' }}
                    </button>
                </div>
            </form>
        </ModalDialog>

        <!-- Modal Reset / Tes Ulang Modul -->
        <ModalDialog
            :open="Boolean(resetModalItem)"
            title="Reset / Tes Ulang Modul"
            :subtitle="resetModalItem ? `Pilih modul milik ${resetModalItem.employee_name} yang ingin direset. Data jawaban lama pada modul terpilih akan dihapus dan akses dibuka kembali.` : ''"
            @close="resetModalItem = null"
        >
            <div v-if="resetModalItem" class="space-y-4 p-5 text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <button
                        v-for="mod in MODULE_OPTIONS.filter((m) => resetModalItem.required_tests.includes(m.key))"
                        :key="mod.key"
                        type="button"
                        @click="toggleResetModule(mod.key)"
                        class="flex items-center justify-between rounded-md border px-3 py-2 font-medium transition"
                        :class="resetForm.modules.includes(mod.key)
                            ? 'border-amber-400 bg-amber-50 text-amber-800 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-200'
                            : 'border-zinc-200 text-zinc-500 dark:border-zinc-800'"
                    >
                        <span>{{ mod.label }}</span>
                        <Check v-if="resetForm.modules.includes(mod.key)" class="h-3.5 w-3.5" />
                    </button>
                </div>

                <div class="flex justify-end gap-2 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                    <button type="button" @click="resetModalItem = null" class="h-8 rounded-md border border-zinc-200 px-3 font-medium dark:border-zinc-800">
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="resetForm.processing || !resetForm.modules.length"
                        @click="submitReset"
                        class="h-8 rounded-md bg-amber-600 px-3.5 font-semibold text-white hover:bg-amber-700 disabled:opacity-50"
                    >
                        {{ resetForm.processing ? 'Mereset...' : 'Reset Modul Terpilih' }}
                    </button>
                </div>
            </div>
        </ModalDialog>
    </WorkspaceLayout>
</template>
