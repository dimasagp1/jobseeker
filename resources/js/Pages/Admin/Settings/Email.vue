<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    Building2,
    Check,
    Copy,
    Eye,
    EyeOff,
    Info,
    KeyRound,
    Mail,
    RotateCcw,
    Send,
    ShieldCheck,
} from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';

const props = defineProps({
    emailSettings: { type: Object, required: true },
    templates: { type: Object, required: true },
    defaultTemplates: { type: Object, required: true },
    placeholders: { type: Array, required: true },
    envFallback: { type: Object, required: true },
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user || {});

function cloneTemplates(source) {
    return JSON.parse(JSON.stringify(source));
}

const form = useForm({
    mail_enabled: Boolean(props.emailSettings.mail_enabled),
    mail_mailer: props.emailSettings.mail_mailer || 'smtp',
    mail_host: props.emailSettings.mail_host || 'smtp.gmail.com',
    mail_port: props.emailSettings.mail_port || 587,
    mail_encryption: props.emailSettings.mail_encryption || 'tls',
    mail_username: props.emailSettings.mail_username || '',
    mail_password: '',
    clear_mail_password: false,
    mail_from_address: props.emailSettings.mail_from_address || '',
    mail_from_name: props.emailSettings.mail_from_name || '',
    mail_reply_to_address: props.emailSettings.mail_reply_to_address || '',
    templates: cloneTemplates(props.templates),
});

const testForm = useForm({
    test_email: authUser.value?.email || '',
});

const showPassword = ref(false);
const activeStatus = ref('pending');
const copiedToken = ref('');

const statusList = computed(() => {
    const statuses = props.defaultTemplates.statuses || {};
    return Object.keys(statuses).map((key) => ({
        key,
        label: statuses[key].label,
    }));
});

const activeStatusTemplate = computed(() => {
    return form.templates.statuses[activeStatus.value] || { subject: '', title: '', body: '' };
});

function applyGmailPreset(mode) {
    form.mail_mailer = 'smtp';
    form.mail_host = 'smtp.gmail.com';
    if (mode === 'ssl') {
        form.mail_port = 465;
        form.mail_encryption = 'ssl';
    } else {
        form.mail_port = 587;
        form.mail_encryption = 'tls';
    }
}

function syncUsernameToFromAddress() {
    if (form.mail_username && !form.mail_from_address) {
        form.mail_from_address = form.mail_username;
    }
}

function copyToken(token) {
    if (navigator?.clipboard?.writeText) {
        navigator.clipboard.writeText(token).catch(() => {});
    }
    copiedToken.value = token;
    setTimeout(() => {
        if (copiedToken.value === token) {
            copiedToken.value = '';
        }
    }, 1500);
}

function resetCurrentStatus() {
    const def = props.defaultTemplates.statuses[activeStatus.value];
    if (!def) return;
    form.templates.statuses[activeStatus.value] = {
        label: def.label,
        subject: def.subject,
        title: def.title,
        body: def.body,
    };
}

function resetAllTemplates() {
    form.templates = cloneTemplates(props.defaultTemplates);
}

function replacePreviewVars(text) {
    const companyName = form.mail_from_name || props.emailSettings.company_name || 'HerbaTech Job Portal';
    const currentLabel = props.defaultTemplates.statuses[activeStatus.value]?.label || activeStatus.value;
    const map = {
        '{nama_pelamar}': 'Budi Santoso',
        '{posisi}': 'Staff Administrasi & Operasional',
        '{nama_perusahaan}': companyName,
        '{no_registrasi}': '#APP-00012',
        '{tanggal_lamar}': '15 Desember 2026, 09:30 WIB',
        '{tenggat_tes}': '27 Desember 2026, 23:59 WIB',
        '{status}': currentLabel,
    };
    return Object.entries(map).reduce((acc, [key, val]) => acc.split(key).join(val), String(text || ''));
}

const previewData = computed(() => ({
    subject: replacePreviewVars(activeStatusTemplate.value.subject),
    greeting: replacePreviewVars(form.templates.greeting),
    intro: replacePreviewVars(form.templates.intro),
    stageTitle: replacePreviewVars(activeStatusTemplate.value.title),
    stageBody: replacePreviewVars(activeStatusTemplate.value.body),
    ctaLabel: replacePreviewVars(form.templates.cta_label),
    closing: replacePreviewVars(form.templates.closing),
    signatureName: replacePreviewVars(form.templates.signature_name),
    footerNote: replacePreviewVars(form.templates.footer_note),
    companyName: form.mail_from_name || props.emailSettings.company_name || 'HerbaTech Job Portal',
    statusLabel: props.defaultTemplates.statuses[activeStatus.value]?.label || activeStatus.value,
}));

function submitSettings() {
    form.post('/admin/email-settings', {
        preserveScroll: true,
        onSuccess: () => {
            form.mail_password = '';
            form.clear_mail_password = false;
        },
    });
}

function submitTestEmail() {
    testForm.post('/admin/email-settings/test', {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Pengaturan Email & Template" />
    <WorkspaceLayout title="Pengaturan Email & Template Pesan">
        <div class="mx-auto max-w-5xl space-y-6 text-xs">
            <!-- Settings Navigation Tabs -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200 pb-3 dark:border-zinc-800">
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        href="/admin/settings"
                        class="inline-flex items-center gap-1.5 rounded-md border border-zinc-200 bg-white px-3 py-1.5 text-xs font-medium text-zinc-600 transition hover:bg-zinc-50 hover:text-zinc-900 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900"
                    >
                        <Building2 class="h-3.5 w-3.5" />
                        <span>Identitas & Tema</span>
                    </Link>
                    <Link
                        href="/admin/email-settings"
                        class="inline-flex items-center gap-1.5 rounded-md bg-brand px-3 py-1.5 text-xs font-semibold text-white"
                    >
                        <Mail class="h-3.5 w-3.5" />
                        <span>Pengaturan Email & Template</span>
                    </Link>
                </div>

                <span
                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold"
                    :class="
                        form.mail_enabled
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300'
                            : 'border-zinc-200 bg-zinc-50 text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400'
                    "
                >
                    <span class="h-1.5 w-1.5 rounded-full" :class="form.mail_enabled ? 'bg-emerald-500' : 'bg-zinc-400'" />
                    {{ form.mail_enabled ? 'Konfigurasi Admin Aktif' : `Fallback .env (${envFallback.mailer.toUpperCase()})` }}
                </span>
            </div>

            <form @submit.prevent="submitSettings" class="space-y-6">
                <!-- Section 1: SMTP & Google App Password -->
                <section class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-zinc-100 pb-4 dark:border-zinc-800">
                        <div>
                            <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Akun Pengirim & SMTP (Google App Password)</h2>
                            <p class="mt-0.5 text-zinc-500">
                                Atur alamat email pengirim dan Google App Password langsung dari panel admin. Pengaturan ini berlaku untuk seluruh email sistem (notifikasi lamaran, verifikasi, dan reset password).
                            </p>
                        </div>

                        <label class="inline-flex cursor-pointer items-center gap-2.5 rounded-md border border-zinc-200 bg-zinc-50 px-3 py-2 dark:border-zinc-800 dark:bg-zinc-900">
                            <input
                                v-model="form.mail_enabled"
                                type="checkbox"
                                class="h-4 w-4 rounded border-zinc-300 text-brand focus:ring-brand dark:border-zinc-700 dark:bg-zinc-950"
                            />
                            <span class="font-semibold text-zinc-800 dark:text-zinc-100">Gunakan Pengaturan Ini</span>
                        </label>
                    </div>

                    <!-- Quick Presets -->
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-medium text-zinc-500">Preset cepat:</span>
                            <button
                                type="button"
                                @click="applyGmailPreset('tls')"
                                class="rounded-md border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-[11px] font-medium text-zinc-700 transition hover:border-brand hover:text-brand-fg dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300"
                            >
                                Gmail SMTP (TLS · Port 587)
                            </button>
                            <button
                                type="button"
                                @click="applyGmailPreset('ssl')"
                                class="rounded-md border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-[11px] font-medium text-zinc-700 transition hover:border-brand hover:text-brand-fg dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300"
                            >
                                Gmail SMTP (SSL · Port 465)
                            </button>
                        </div>

                        <div class="flex items-center gap-2">
                            <label class="font-medium text-zinc-600 dark:text-zinc-400">Mode Pengiriman:</label>
                            <select
                                v-model="form.mail_mailer"
                                class="h-8 rounded-md border-zinc-300 bg-white px-2.5 text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            >
                                <option value="smtp">SMTP (Kirim Email Nyata)</option>
                                <option value="log">Log (Simpan ke Log saja)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Sender Identity & Credentials -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">
                                Akun Email / Username SMTP <span v-if="form.mail_enabled && form.mail_mailer === 'smtp'" class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model="form.mail_username"
                                @blur="syncUsernameToFromAddress"
                                type="text"
                                placeholder="contoh: rekrutmen.perusahaan@gmail.com"
                                class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            />
                            <p v-if="form.errors.mail_username" class="mt-1 text-[11px] text-rose-500">{{ form.errors.mail_username }}</p>
                        </div>

                        <div>
                            <div class="mb-1 flex items-center justify-between">
                                <label class="font-medium text-zinc-800 dark:text-zinc-200">Google App Password / Password SMTP</label>
                                <span
                                    v-if="emailSettings.has_mail_password && !form.clear_mail_password"
                                    class="inline-flex items-center gap-1 rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300"
                                >
                                    <ShieldCheck class="h-3 w-3" />
                                    Tersimpan (Terenkripsi)
                                </span>
                            </div>
                            <div class="relative">
                                <input
                                    v-model="form.mail_password"
                                    :type="showPassword ? 'text' : 'password'"
                                    autocomplete="new-password"
                                    :placeholder="emailSettings.has_mail_password ? 'Kosongkan jika tidak ingin mengganti' : 'xxxx xxxx xxxx xxxx'"
                                    class="h-9 w-full rounded-md border-zinc-300 bg-white pl-3 pr-9 font-mono text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 flex items-center px-2.5 text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200"
                                    :title="showPassword ? 'Sembunyikan' : 'Tampilkan'"
                                >
                                    <EyeOff v-if="showPassword" class="h-4 w-4" />
                                    <Eye v-else class="h-4 w-4" />
                                </button>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
                                <p class="text-[11px] text-zinc-500">Spasi pada 16 karakter App Password Google dibersihkan otomatis.</p>
                                <label
                                    v-if="emailSettings.has_mail_password"
                                    class="inline-flex cursor-pointer items-center gap-1.5 text-[11px] text-rose-600 dark:text-rose-400"
                                >
                                    <input v-model="form.clear_mail_password" type="checkbox" class="h-3.5 w-3.5 rounded border-zinc-300 text-rose-600 focus:ring-rose-500" />
                                    <span>Hapus password tersimpan</span>
                                </label>
                            </div>
                            <p v-if="form.errors.mail_password" class="mt-1 text-[11px] text-rose-500">{{ form.errors.mail_password }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">
                                Alamat Email Pengirim (From Address) <span v-if="form.mail_enabled && form.mail_mailer === 'smtp'" class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model="form.mail_from_address"
                                type="email"
                                placeholder="contoh: rekrutmen.perusahaan@gmail.com"
                                class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            />
                            <p class="mt-1 text-[11px] text-zinc-500">Untuk Gmail, sebaiknya sama dengan Akun Email / Username SMTP di atas.</p>
                            <p v-if="form.errors.mail_from_address" class="mt-1 text-[11px] text-rose-500">{{ form.errors.mail_from_address }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">Nama Pengirim (From Name)</label>
                            <input
                                v-model="form.mail_from_name"
                                type="text"
                                placeholder="contoh: Tim Rekrutmen & HRD"
                                class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            />
                            <p v-if="form.errors.mail_from_name" class="mt-1 text-[11px] text-rose-500">{{ form.errors.mail_from_name }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">Alamat Reply-To (Opsional)</label>
                            <input
                                v-model="form.mail_reply_to_address"
                                type="email"
                                placeholder="contoh: hrd@perusahaan.co.id"
                                class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            />
                            <p class="mt-1 text-[11px] text-zinc-500">Jika pelamar membalas email, balasan akan diarahkan ke alamat ini.</p>
                            <p v-if="form.errors.mail_reply_to_address" class="mt-1 text-[11px] text-rose-500">{{ form.errors.mail_reply_to_address }}</p>
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <div class="col-span-3 sm:col-span-1">
                                <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">SMTP Host</label>
                                <input
                                    v-model="form.mail_host"
                                    type="text"
                                    placeholder="smtp.gmail.com"
                                    class="h-9 w-full rounded-md border-zinc-300 bg-white px-2.5 text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                                <p v-if="form.errors.mail_host" class="mt-1 text-[11px] text-rose-500">{{ form.errors.mail_host }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">Port</label>
                                <input
                                    v-model.number="form.mail_port"
                                    type="number"
                                    min="1"
                                    max="65535"
                                    placeholder="587"
                                    class="h-9 w-full rounded-md border-zinc-300 bg-white px-2.5 text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                                <p v-if="form.errors.mail_port" class="mt-1 text-[11px] text-rose-500">{{ form.errors.mail_port }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">Enkripsi</label>
                                <select
                                    v-model="form.mail_encryption"
                                    class="h-9 w-full rounded-md border-zinc-300 bg-white px-2 text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                >
                                    <option value="tls">TLS (STARTTLS)</option>
                                    <option value="ssl">SSL (SMTPS)</option>
                                    <option value="none">Tanpa Enkripsi</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Google App Password Guide -->
                    <div class="flex items-start gap-2.5 rounded-md border border-zinc-200 bg-zinc-50 p-3 text-[11px] leading-relaxed text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900/70 dark:text-zinc-400">
                        <KeyRound class="mt-0.5 h-4 w-4 shrink-0 text-brand-fg" />
                        <div>
                            <p class="font-semibold text-zinc-800 dark:text-zinc-200">Cara membuat Google App Password (Gmail):</p>
                            <p class="mt-0.5">
                                Buka <strong>myaccount.google.com</strong> &rarr; <strong>Keamanan (Security)</strong> &rarr; aktifkan <strong>Verifikasi 2 Langkah (2-Step Verification)</strong> &rarr; buka menu <strong>Sandi Aplikasi (App Passwords)</strong> &rarr; buat nama aplikasi (mis. <em>Job Portal</em>), lalu salin 16 karakter sandi ke kolom di atas.
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Section 2: General Email Copy -->
                <section class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Template Isi Pesan Email ke Pelamar</h2>
                            <p class="mt-0.5 text-zinc-500">
                                Ubah teks umum dan pesan khusus untuk setiap status lamaran. Klik variabel di bawah untuk menyalin dan tempelkan ke subjek atau isi pesan.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="resetAllTemplates"
                            class="inline-flex items-center gap-1.5 rounded-md border border-zinc-200 bg-white px-2.5 py-1.5 text-[11px] font-medium text-zinc-600 transition hover:bg-zinc-50 hover:text-zinc-900 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300"
                        >
                            <RotateCcw class="h-3.5 w-3.5" />
                            <span>Reset Semua ke Default</span>
                        </button>
                    </div>

                    <!-- Placeholder Tokens -->
                    <div class="rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900/60">
                        <p class="mb-2 text-[11px] font-semibold text-zinc-700 dark:text-zinc-300">Variabel Dinamis (klik untuk salin):</p>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="item in placeholders"
                                :key="item.token"
                                type="button"
                                @click="copyToken(item.token)"
                                :title="item.description"
                                class="inline-flex items-center gap-1 rounded border border-zinc-200 bg-white px-2 py-1 font-mono text-[11px] text-zinc-700 transition hover:border-brand hover:text-brand-fg dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-300"
                            >
                                <span>{{ item.token }}</span>
                                <Check v-if="copiedToken === item.token" class="h-3 w-3 text-emerald-500" />
                                <Copy v-else class="h-3 w-3 opacity-50" />
                            </button>
                        </div>
                    </div>

                    <!-- Common Header/Footer Text -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">Salam Pembuka</label>
                            <input
                                v-model="form.templates.greeting"
                                type="text"
                                required
                                class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            />
                            <p v-if="form.errors['templates.greeting']" class="mt-1 text-[11px] text-rose-500">{{ form.errors['templates.greeting'] }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">Label Tombol Portal (CTA)</label>
                            <input
                                v-model="form.templates.cta_label"
                                type="text"
                                required
                                class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            />
                            <p v-if="form.errors['templates.cta_label']" class="mt-1 text-[11px] text-rose-500">{{ form.errors['templates.cta_label'] }}</p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">Paragraf Pembuka</label>
                            <textarea
                                v-model="form.templates.intro"
                                rows="2"
                                required
                                class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            />
                            <p v-if="form.errors['templates.intro']" class="mt-1 text-[11px] text-rose-500">{{ form.errors['templates.intro'] }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">Kalimat Penutup</label>
                            <input
                                v-model="form.templates.closing"
                                type="text"
                                required
                                class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            />
                            <p v-if="form.errors['templates.closing']" class="mt-1 text-[11px] text-rose-500">{{ form.errors['templates.closing'] }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">Nama Penanda Tangan</label>
                            <input
                                v-model="form.templates.signature_name"
                                type="text"
                                required
                                class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            />
                            <p v-if="form.errors['templates.signature_name']" class="mt-1 text-[11px] text-rose-500">{{ form.errors['templates.signature_name'] }}</p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">Catatan Footer</label>
                            <input
                                v-model="form.templates.footer_note"
                                type="text"
                                required
                                class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            />
                            <p v-if="form.errors['templates.footer_note']" class="mt-1 text-[11px] text-rose-500">{{ form.errors['templates.footer_note'] }}</p>
                        </div>
                    </div>

                    <!-- Per-Status Editor + Live Preview -->
                    <div class="border-t border-zinc-100 pt-4 dark:border-zinc-800">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <p class="font-semibold text-zinc-900 dark:text-zinc-100">Subjek & Isi Pesan Per Status Lamaran</p>
                            <button
                                type="button"
                                @click="resetCurrentStatus"
                                class="inline-flex items-center gap-1 text-[11px] font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200"
                            >
                                <RotateCcw class="h-3 w-3" />
                                <span>Reset status ini</span>
                            </button>
                        </div>

                        <!-- Status Pills -->
                        <div class="mb-4 flex flex-wrap gap-1.5">
                            <button
                                v-for="st in statusList"
                                :key="st.key"
                                type="button"
                                @click="activeStatus = st.key"
                                class="rounded-md border px-2.5 py-1.5 text-[11px] font-medium transition"
                                :class="
                                    activeStatus === st.key
                                        ? 'border-brand bg-brand text-white'
                                        : 'border-zinc-200 bg-white text-zinc-600 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800'
                                "
                            >
                                {{ st.label }}
                            </button>
                        </div>

                        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                            <!-- Status Form Inputs -->
                            <div class="space-y-3.5">
                                <div>
                                    <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">Subjek Email</label>
                                    <input
                                        v-model="form.templates.statuses[activeStatus].subject"
                                        type="text"
                                        required
                                        class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                    />
                                    <p v-if="form.errors[`templates.statuses.${activeStatus}.subject`]" class="mt-1 text-[11px] text-rose-500">
                                        {{ form.errors[`templates.statuses.${activeStatus}.subject`] }}
                                    </p>
                                </div>

                                <div>
                                    <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">Judul Kotak Informasi Tahap</label>
                                    <input
                                        v-model="form.templates.statuses[activeStatus].title"
                                        type="text"
                                        required
                                        class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                    />
                                    <p v-if="form.errors[`templates.statuses.${activeStatus}.title`]" class="mt-1 text-[11px] text-rose-500">
                                        {{ form.errors[`templates.statuses.${activeStatus}.title`] }}
                                    </p>
                                </div>

                                <div>
                                    <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">Isi Pesan Tahap</label>
                                    <textarea
                                        v-model="form.templates.statuses[activeStatus].body"
                                        rows="6"
                                        required
                                        class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-sm leading-relaxed dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                    />
                                    <p v-if="form.errors[`templates.statuses.${activeStatus}.body`]" class="mt-1 text-[11px] text-rose-500">
                                        {{ form.errors[`templates.statuses.${activeStatus}.body`] }}
                                    </p>
                                </div>
                            </div>

                            <!-- Live Email Preview -->
                            <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3.5 dark:border-zinc-800 dark:bg-zinc-900/50">
                                <div class="mb-2.5 flex items-center justify-between border-b border-zinc-200 pb-2 dark:border-zinc-800">
                                    <span class="text-[11px] font-semibold uppercase tracking-wide text-zinc-500">Pratinjau Email</span>
                                    <span class="truncate text-[11px] text-zinc-500">Dari: {{ form.mail_from_address || envFallback.from_address }}</span>
                                </div>
                                <p class="mb-2.5 text-[11px] text-zinc-600 dark:text-zinc-300">
                                    <span class="font-semibold">Subjek:</span> {{ previewData.subject }}
                                </p>
                                <div class="overflow-hidden rounded-md border border-zinc-200 bg-white text-zinc-800 shadow-sm dark:border-zinc-700">
                                    <div class="h-1 bg-brand" />
                                    <div class="space-y-2.5 p-4 text-[11.5px] leading-relaxed">
                                        <div>
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-brand-fg">Pembaruan Status Rekrutmen</p>
                                            <p class="text-sm font-bold text-zinc-900">{{ previewData.companyName }}</p>
                                        </div>
                                        <p class="font-semibold text-zinc-900">{{ previewData.greeting }}</p>
                                        <p class="whitespace-pre-line text-zinc-600">{{ previewData.intro }}</p>
                                        <div class="rounded border border-zinc-200 bg-zinc-50 px-2.5 py-2 text-[11px]">
                                            <div class="flex justify-between gap-2 py-0.5"><span class="text-zinc-500">No. Registrasi</span><span class="font-mono font-semibold">#APP-00012</span></div>
                                            <div class="flex justify-between gap-2 py-0.5"><span class="text-zinc-500">Posisi</span><span class="font-semibold">Staff Administrasi & Operasional</span></div>
                                            <div class="flex justify-between gap-2 py-0.5"><span class="text-zinc-500">Status</span><span class="font-semibold text-brand-fg">{{ previewData.statusLabel }}</span></div>
                                            <div v-if="['test_invited', 'test_in_progress'].includes(activeStatus)" class="flex justify-between gap-2 py-0.5"><span class="text-zinc-500">Tenggat Tes</span><span class="font-semibold text-amber-700">27 Desember 2026, 23:59 WIB</span></div>
                                        </div>
                                        <div class="rounded border border-zinc-200 border-l-4 border-l-brand bg-white p-2.5">
                                            <p class="font-bold text-zinc-900">{{ previewData.stageTitle }}</p>
                                            <p class="mt-1 whitespace-pre-line text-zinc-600">{{ previewData.stageBody }}</p>
                                        </div>
                                        <div>
                                            <span class="inline-block rounded bg-brand px-3 py-1.5 text-[11px] font-semibold text-white">
                                                {{ previewData.ctaLabel }} &rarr;
                                            </span>
                                        </div>
                                        <div class="border-t border-zinc-100 pt-2 text-[11px] text-zinc-500">
                                            <p class="whitespace-pre-line">{{ previewData.closing }}</p>
                                            <p class="mt-1.5">Hormat kami,</p>
                                            <p class="font-semibold text-zinc-900">{{ previewData.signatureName }}</p>
                                        </div>
                                    </div>
                                    <div class="border-t border-zinc-200 bg-zinc-50 px-4 py-2 text-center text-[10px] text-zinc-500">
                                        {{ previewData.footerNote }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="h-9 rounded-md bg-brand px-5 text-xs font-semibold text-white hover:bg-brand-hover disabled:opacity-60"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan Email & Template' }}
                    </button>
                </div>
            </form>

            <!-- Section 3: Test Email Connection -->
            <section class="rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Uji Koneksi Kirim Email</h2>
                        <p class="mt-0.5 text-zinc-500">
                            Kirim email percobaan menggunakan pengaturan yang telah tersimpan untuk memastikan alamat email & Google App Password berfungsi.
                        </p>
                    </div>
                </div>

                <div v-if="form.isDirty" class="mt-3 flex items-center gap-2 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300">
                    <Info class="h-3.5 w-3.5 shrink-0" />
                    <span>Ada perubahan yang belum disimpan. Klik <strong>Simpan Pengaturan Email & Template</strong> terlebih dahulu sebelum menguji pengiriman.</span>
                </div>

                <form @submit.prevent="submitTestEmail" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="flex-1">
                        <label class="mb-1 block font-medium text-zinc-800 dark:text-zinc-200">Email Tujuan Uji Coba</label>
                        <input
                            v-model="testForm.test_email"
                            type="email"
                            required
                            placeholder="nama@email.com"
                            class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        />
                        <p v-if="testForm.errors.test_email" class="mt-1 text-[11px] text-rose-500">{{ testForm.errors.test_email }}</p>
                    </div>
                    <button
                        type="submit"
                        :disabled="testForm.processing"
                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-md border border-zinc-300 bg-zinc-900 px-4 text-xs font-semibold text-white transition hover:bg-zinc-800 disabled:opacity-60 dark:border-zinc-700 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-white"
                    >
                        <Send class="h-3.5 w-3.5" />
                        <span>{{ testForm.processing ? 'Mengirim...' : 'Kirim Email Tes' }}</span>
                    </button>
                </form>
            </section>
        </div>
    </WorkspaceLayout>
</template>
