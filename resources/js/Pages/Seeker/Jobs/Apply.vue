<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, Plus, RotateCcw, Trash2, WifiOff } from 'lucide-vue-next';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';

const props = defineProps({
    job: { type: Object, required: true },
    applicant: { type: Object, required: true },
    referenceTypes: { type: Array, default: () => [] },
});

const QUESTION_KEYS = ['q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10', 'q11', 'q12', 'q13', 'q14', 'q15', 'q16'];
const createDefaultQuestions = () => ({
    q1: 'Ya',
    q2: 'Ya',
    q3: 'Ya',
    q4: 'Ya',
    q5: '',
    q6: 7,
    q7: '',
    q8: '',
    q9: 'Fleksibel',
    q10: '',
    q11: '',
    q12: '',
    q13: '',
    q14: '',
    q15: '',
    q16: props.applicant?.address || '',
});

const page = usePage();
const storageKey = `job_apply_draft_u${page.props.auth?.user?.id || 'guest'}_j${props.job.id}`;

const step = ref(1);
const step1El = ref(null);
const step2El = ref(null);
const isOnline = ref(typeof navigator !== 'undefined' ? navigator.onLine : true);
const draftRestored = ref(false);
const lastSavedLabel = ref('');
const restoredFileNotice = ref('');
const networkError = ref('');

let isHydrating = true;
let removeExceptionListener = null;

function createEmptyReference() {
    return {
        reference_type_id: props.referenceTypes[0]?.id ?? '',
        full_name: '',
        relationship: '',
        whatsapp_number: '',
        email: '',
    };
}

const form = useForm({
    use_existing_resume: props.applicant.has_resume,
    resume: null,
    cover_letter_file: null,
    ...createDefaultQuestions(),
    references: props.referenceTypes.length ? [createEmptyReference()] : [],
});

function formatSavedTime(isoString) {
    try {
        const date = isoString ? new Date(isoString) : new Date();
        return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    } catch {
        return '';
    }
}

function saveDraft() {
    if (isHydrating) return;

    const questionsPayload = {};
    for (const key of QUESTION_KEYS) {
        questionsPayload[key] = form[key];
    }

    const payload = {
        step: step.value,
        use_existing_resume: Boolean(form.use_existing_resume),
        questions: questionsPayload,
        references: form.references.map((item) => ({
            reference_type_id: item.reference_type_id ?? '',
            full_name: item.full_name ?? '',
            relationship: item.relationship ?? '',
            whatsapp_number: item.whatsapp_number ?? '',
            email: item.email ?? '',
        })),
        pendingResumeName: !form.use_existing_resume ? (form.resume?.name || null) : null,
        pendingCoverLetterName: form.cover_letter_file?.name || null,
        savedAt: new Date().toISOString(),
    };

    try {
        localStorage.setItem(storageKey, JSON.stringify(payload));
        lastSavedLabel.value = formatSavedTime(payload.savedAt);
    } catch {
        // Abaikan jika browser memblokir storage atau kuota penuh
    }
}

function hydrateDraft() {
    try {
        const raw = localStorage.getItem(storageKey);
        if (!raw) return;

        const parsed = JSON.parse(raw);
        if (!parsed || typeof parsed !== 'object') return;

        if (typeof parsed.use_existing_resume === 'boolean') {
            form.use_existing_resume = props.applicant.has_resume ? parsed.use_existing_resume : false;
        }

        if (parsed.questions && typeof parsed.questions === 'object') {
            for (const key of QUESTION_KEYS) {
                if (parsed.questions[key] !== undefined && parsed.questions[key] !== null) {
                    form[key] = parsed.questions[key];
                }
            }
        }

        if (props.referenceTypes.length && Array.isArray(parsed.references) && parsed.references.length > 0) {
            const validTypeIds = new Set(props.referenceTypes.map((rt) => Number(rt.id)));
            const fallbackTypeId = props.referenceTypes[0]?.id ?? '';

            form.references = parsed.references.map((item) => {
                const candidateId = Number(item?.reference_type_id);
                return {
                    reference_type_id: validTypeIds.has(candidateId) ? candidateId : fallbackTypeId,
                    full_name: typeof item?.full_name === 'string' ? item.full_name : '',
                    relationship: typeof item?.relationship === 'string' ? item.relationship : '',
                    whatsapp_number: typeof item?.whatsapp_number === 'string' ? item.whatsapp_number : '',
                    email: typeof item?.email === 'string' ? item.email : '',
                };
            });
        }

        if ([1, 2, 3].includes(Number(parsed.step))) {
            step.value = Number(parsed.step);
        }

        const missingFiles = [];
        if (parsed.pendingResumeName && !form.use_existing_resume) {
            missingFiles.push(`CV (${parsed.pendingResumeName})`);
        }
        if (parsed.pendingCoverLetterName) {
            missingFiles.push(`Surat Lamaran (${parsed.pendingCoverLetterName})`);
        }
        if (missingFiles.length) {
            restoredFileNotice.value = `File ${missingFiles.join(' dan ')} perlu dipilih ulang karena browser tidak dapat menyimpan file lokal setelah reload.`;
        }

        draftRestored.value = true;
        lastSavedLabel.value = formatSavedTime(parsed.savedAt);
    } catch {
        // Abaikan cache yang rusak
    } finally {
        isHydrating = false;
    }
}

function clearDraftStorage() {
    try {
        localStorage.removeItem(storageKey);
    } catch {
        // Abaikan error storage
    }
    lastSavedLabel.value = '';
    draftRestored.value = false;
}

function resetDraft() {
    if (!confirm('Hapus draft isian kuesioner yang tersimpan dan mulai ulang?')) {
        return;
    }

    isHydrating = true;
    clearDraftStorage();
    restoredFileNotice.value = '';
    networkError.value = '';
    form.clearErrors();
    form.use_existing_resume = props.applicant.has_resume;
    form.resume = null;
    form.cover_letter_file = null;
    Object.assign(form, createDefaultQuestions());
    form.references = props.referenceTypes.length ? [createEmptyReference()] : [];
    step.value = 1;
    nextTick(() => {
        isHydrating = false;
    });
}

function handleOnline() {
    isOnline.value = true;
    networkError.value = '';
}

function handleOffline() {
    isOnline.value = false;
    saveDraft();
}

watch(
    () => [
        step.value,
        form.use_existing_resume,
        form.resume?.name,
        form.cover_letter_file?.name,
        ...QUESTION_KEYS.map((key) => form[key]),
        form.references,
    ],
    () => {
        saveDraft();
    },
    { deep: true }
);

onMounted(() => {
    hydrateDraft();
    window.addEventListener('online', handleOnline);
    window.addEventListener('offline', handleOffline);
    window.addEventListener('beforeunload', saveDraft);
    window.addEventListener('pagehide', saveDraft);

    removeExceptionListener = router.on('exception', () => {
        if (form.processing || !navigator.onLine) {
            saveDraft();
            networkError.value =
                'Gagal terhubung ke server (koneksi internet terputus). Isian kuesioner Anda tetap aman tersimpan di browser ini—silakan coba kirim ulang setelah internet kembali normal.';
        }
    });
});

onBeforeUnmount(() => {
    window.removeEventListener('online', handleOnline);
    window.removeEventListener('offline', handleOffline);
    window.removeEventListener('beforeunload', saveDraft);
    window.removeEventListener('pagehide', saveDraft);
    if (typeof removeExceptionListener === 'function') {
        removeExceptionListener();
    }
});

function addReference() {
    form.references.push(createEmptyReference());
}

function removeReference(idx) {
    if (form.references.length > 1) {
        form.references.splice(idx, 1);
    }
}

function validateVisibleStep(stepNumber) {
    const container = stepNumber === 1 ? step1El.value : stepNumber === 2 ? step2El.value : null;
    if (!container) return true;

    const controls = Array.from(container.querySelectorAll('input, select, textarea'));
    for (const el of controls) {
        if (!el.checkValidity()) {
            el.reportValidity();
            return false;
        }
    }
    return true;
}

function goToStep(target) {
    if (target <= step.value) {
        step.value = target;
        return;
    }

    if (step.value === 1 && !validateVisibleStep(1)) {
        return;
    }

    if (target === 3) {
        if (step.value === 1) {
            step.value = 2;
            nextTick(() => {
                if (validateVisibleStep(2)) {
                    step.value = 3;
                }
            });
            return;
        }

        if (!validateVisibleStep(2)) {
            return;
        }
    }

    step.value = target;
}

function submit() {
    saveDraft();
    networkError.value = '';

    if (typeof navigator !== 'undefined' && !navigator.onLine) {
        isOnline.value = false;
        networkError.value =
            'Koneksi internet sedang terputus. Jawaban kuesioner Anda tetap tersimpan di browser ini. Silakan klik "Kirim Lamaran Sekarang" kembali setelah internet terhubung.';
        return;
    }

    form.post(`/seeker/jobs/${props.job.id}/submit`, {
        forceFormData: true,
        onSuccess: () => {
            clearDraftStorage();
        },
        onError: () => {
            if (Object.keys(form.errors).length === 0) return;
            if (form.errors.resume || form.errors.cover_letter_file || form.errors.use_existing_resume) {
                step.value = 1;
            } else {
                step.value = 2;
            }
        },
    });
}
</script>

<template>
    <Head :title="`Lamar: ${job.title}`" />
    <SeekerLayout>
        <div class="mx-auto max-w-3xl space-y-5 text-xs">
            <div class="flex items-center justify-between">
                <Link :href="`/seeker/jobs/${job.id}`" class="inline-flex items-center gap-1.5 font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
                    <ArrowLeft class="h-3.5 w-3.5" /> Kembali
                </Link>
                <span class="text-zinc-500">Langkah {{ step }} dari 3</span>
            </div>

            <div>
                <h1 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">Lamar: {{ job.title }}</h1>
                <p class="mt-0.5 text-zinc-500">{{ job.location_name }} · Lengkapi dokumen, kuesioner, dan referensi kerja.</p>
            </div>

            <!-- Stepper -->
            <div class="grid grid-cols-3 gap-2">
                <button
                    v-for="s in [
                        { id: 1, label: '1. Dokumen' },
                        { id: 2, label: '2. Kuesioner & Referensi' },
                        { id: 3, label: '3. Review & Kirim' },
                    ]"
                    :key="s.id"
                    type="button"
                    @click="goToStep(s.id)"
                    class="rounded-md border px-3 py-2 text-center font-medium transition"
                    :class="step === s.id ? 'border-brand bg-brand text-white' : 'border-zinc-200 bg-white text-zinc-600 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-400'"
                >
                    {{ s.label }}
                </button>
            </div>

            <div v-if="!isOnline" class="flex items-start gap-2.5 rounded-md border border-amber-300 bg-amber-50 p-3.5 text-amber-900 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-200">
                <WifiOff class="mt-0.5 h-4 w-4 shrink-0" />
                <div>
                    <p class="font-semibold">Koneksi internet terputus</p>
                    <p class="mt-0.5 text-[11px]">Isian kuesioner dan referensi Anda tetap aman tersimpan otomatis di browser ini. Silakan lanjutkan pengisian dan klik kirim setelah internet kembali terhubung.</p>
                </div>
            </div>

            <div v-if="networkError" class="rounded-md border border-rose-200 bg-rose-50 p-3.5 text-rose-800 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-200">
                {{ networkError }}
            </div>

            <div v-if="draftRestored || lastSavedLabel" class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-emerald-200 bg-emerald-50/70 px-3.5 py-2 text-[11px] text-emerald-800 dark:border-emerald-900/70 dark:bg-emerald-950/40 dark:text-emerald-200">
                <span class="inline-flex items-center gap-1.5">
                    <CheckCircle2 class="h-3.5 w-3.5 shrink-0" />
                    <span>
                        {{ draftRestored ? 'Draft pengisian sebelumnya berhasil dipulihkan.' : 'Draft kuesioner tersimpan otomatis di browser.' }}
                        <template v-if="lastSavedLabel"> ({{ lastSavedLabel }})</template>
                    </span>
                </span>
                <button type="button" @click="resetDraft" class="inline-flex items-center gap-1 font-medium underline hover:opacity-80">
                    <RotateCcw class="h-3 w-3" /> Reset Draft
                </button>
            </div>

            <div v-if="restoredFileNotice" class="rounded-md border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                {{ restoredFileNotice }}
            </div>

            <div v-if="Object.keys(form.errors).length" class="rounded-md border border-rose-200 bg-rose-50 p-3.5 text-rose-800 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-200">
                <p class="font-semibold">Mohon periksa kembali isian berikut:</p>
                <ul class="mt-1 list-disc pl-4">
                    <li v-for="(err, key) in form.errors" :key="key">{{ err }}</li>
                </ul>
            </div>

            <form @submit.prevent="submit" novalidate class="rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <!-- STEP 1: DOKUMEN -->
                <div ref="step1El" v-show="step === 1" class="space-y-4">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div><label class="mb-1 block font-medium text-zinc-500">Nama Pelamar</label><input :value="applicant.name" readonly class="h-9 w-full rounded-md border-zinc-200 bg-zinc-50 px-3 text-sm dark:border-zinc-800 dark:bg-zinc-900" /></div>
                        <div><label class="mb-1 block font-medium text-zinc-500">Email</label><input :value="applicant.email" readonly class="h-9 w-full rounded-md border-zinc-200 bg-zinc-50 px-3 text-sm dark:border-zinc-800 dark:bg-zinc-900" /></div>
                    </div>

                    <div v-if="applicant.has_resume" class="flex items-center justify-between rounded-md border border-zinc-200 bg-zinc-50 p-3.5 dark:border-zinc-800 dark:bg-zinc-900">
                        <div>
                            <p class="font-semibold">Gunakan CV dari Profil Utama</p>
                            <p class="text-[11px] text-zinc-500">{{ applicant.resume_filename }}</p>
                        </div>
                        <input v-model="form.use_existing_resume" type="checkbox" class="rounded border-zinc-300 text-brand focus:ring-brand" />
                    </div>

                    <div v-if="!form.use_existing_resume">
                        <label class="mb-1 block font-medium">Unggah CV Baru (PDF / DOCX, maks 5MB)</label>
                        <input type="file" accept=".pdf,.doc,.docx" :required="!form.use_existing_resume" @change="form.resume = $event.target.files[0]" class="w-full text-xs text-zinc-500" />
                    </div>

                    <div>
                        <label class="mb-1 block font-medium">Surat Lamaran / Cover Letter (Opsional)</label>
                        <input type="file" accept=".pdf,.doc,.docx" @change="form.cover_letter_file = $event.target.files[0]" class="w-full text-xs text-zinc-500" />
                    </div>

                    <div class="flex justify-end border-t border-zinc-200 pt-4 dark:border-zinc-800">
                        <button type="button" @click="goToStep(2)" class="h-9 rounded-md bg-brand px-5 font-semibold text-white hover:bg-brand-hover">Lanjut Langkah 2 →</button>
                    </div>
                </div>

                <!-- STEP 2: KUESIONER & REFERENSI -->
                <div ref="step2El" v-show="step === 2" class="space-y-5">
                    <h2 class="border-b border-zinc-200 pb-2 text-sm font-semibold dark:border-zinc-800">Bagian I: Kualifikasi & Kesediaan</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block font-medium">1. Data profil & dokumen benar?</label>
                            <select v-model="form.q1" required class="h-9 w-full rounded-md border-zinc-300 bg-white text-xs dark:border-zinc-700 dark:bg-zinc-900">
                                <option value="Ya">Ya, benar dan dapat dipertanggungjawabkan</option>
                                <option value="Tidak">Tidak</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block font-medium">2. Bersedia bekerja penuh waktu?</label>
                            <select v-model="form.q2" required class="h-9 w-full rounded-md border-zinc-300 bg-white text-xs dark:border-zinc-700 dark:bg-zinc-900">
                                <option value="Ya">Ya, bersedia</option>
                                <option value="Tidak">Tidak</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block font-medium">3. Bersedia relokasi mandiri jika luar kota?</label>
                            <select v-model="form.q3" required class="h-9 w-full rounded-md border-zinc-300 bg-white text-xs dark:border-zinc-700 dark:bg-zinc-900">
                                <option value="Ya">Ya / sudah berdomisili sama</option>
                                <option value="Tidak">Tidak bersedia</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block font-medium">4. Memiliki kendaraan pribadi?</label>
                            <select v-model="form.q4" required class="h-9 w-full rounded-md border-zinc-300 bg-white text-xs dark:border-zinc-700 dark:bg-zinc-900">
                                <option value="Ya">Ya</option>
                                <option value="Tidak">Tidak</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block font-medium">5. Ekspektasi Gaji Bulanan (Rp)</label>
                            <input v-model="form.q5" type="number" required placeholder="Contoh: 7000000" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900" />
                        </div>
                        <div>
                            <label class="mb-1 block font-medium">6. Tingkat Keahlian Teknis (1-10): <strong class="text-brand-fg">{{ form.q6 }}</strong></label>
                            <input v-model="form.q6" type="range" min="1" max="10" class="mt-2 w-full accent-brand" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-medium">7. Tanggal tercepat bisa mulai bekerja</label>
                            <input v-model="form.q15" type="date" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900 sm:w-64" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-medium">8. Alamat Domisili Saat Ini</label>
                            <textarea
                                v-model="form.q16"
                                rows="2"
                                required
                                placeholder="Tuliskan alamat tempat tinggal saat ini (Jalan, RT/RW, Desa/Kelurahan, Kecamatan, Kab/Kota, Provinsi)"
                                class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-xs dark:border-zinc-700 dark:bg-zinc-900"
                            />
                        </div>
                    </div>

                    <h2 class="border-b border-zinc-200 pb-2 pt-2 text-sm font-semibold dark:border-zinc-800">Bagian II: Esai Singkat</h2>
                    <div class="space-y-3">
                        <div><label class="mb-1 block font-medium">9. Pencapaian terbesar karier/pendidikan Anda</label><textarea v-model="form.q7" rows="2" required class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-xs dark:border-zinc-700 dark:bg-zinc-900" /></div>
                        <div><label class="mb-1 block font-medium">10. Satu keahlian spesifik paling relevan untuk posisi ini</label><input v-model="form.q8" type="text" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900" /></div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block font-medium">11. Preferensi gaya kerja</label>
                                <select v-model="form.q9" required class="h-9 w-full rounded-md border-zinc-300 bg-white text-xs dark:border-zinc-700 dark:bg-zinc-900">
                                    <option value="Mandiri">Mandiri</option>
                                    <option value="Kolaborasi Tim">Kolaborasi Tim</option>
                                    <option value="Fleksibel">Fleksibel</option>
                                </select>
                            </div>
                            <div><label class="mb-1 block font-medium">12. Budaya kerja yang memotivasi Anda</label><input v-model="form.q10" type="text" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900" /></div>
                        </div>
                        <div><label class="mb-1 block font-medium">13. Cara menyikapi kritik dari atasan</label><textarea v-model="form.q11" rows="2" required class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-xs dark:border-zinc-700 dark:bg-zinc-900" /></div>
                        <div><label class="mb-1 block font-medium">14. Pengalaman menghadapi perbedaan pendapat dalam tim</label><textarea v-model="form.q12" rows="2" required class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-xs dark:border-zinc-700 dark:bg-zinc-900" /></div>
                        <div><label class="mb-1 block font-medium">15. Mengapa tertarik melamar di perusahaan kami?</label><textarea v-model="form.q13" rows="2" required class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-xs dark:border-zinc-700 dark:bg-zinc-900" /></div>
                        <div><label class="mb-1 block font-medium">16. Target karier Anda dalam 1–3 tahun ke depan</label><input v-model="form.q14" type="text" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900" /></div>
                    </div>

                    <!-- References -->
                    <div v-if="referenceTypes.length" class="space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-semibold">Bagian III: Referensi Kerja (Minimal 1)</h2>
                            <button type="button" @click="addReference" class="inline-flex h-7 items-center gap-1 rounded-md border border-zinc-200 px-2.5 text-xs font-medium dark:border-zinc-800">
                                <Plus class="h-3 w-3" /> Tambah
                            </button>
                        </div>
                        <div v-for="(refItem, idx) in form.references" :key="idx" class="space-y-3 rounded-md border border-zinc-200 bg-zinc-50 p-3.5 dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold">Referensi #{{ idx + 1 }}</span>
                                <button v-if="form.references.length > 1" type="button" @click="removeReference(idx)" class="text-rose-500"><Trash2 class="h-3.5 w-3.5" /></button>
                            </div>
                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <select v-model="refItem.reference_type_id" required class="h-9 rounded-md border-zinc-300 bg-white text-xs dark:border-zinc-700 dark:bg-zinc-950">
                                    <option v-for="rt in referenceTypes" :key="rt.id" :value="rt.id">{{ rt.name }}</option>
                                </select>
                                <input v-model="refItem.full_name" type="text" required placeholder="Nama Lengkap Referensi" class="h-9 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950" />
                                <input v-model="refItem.relationship" type="text" required placeholder="Hubungan (mis. Mantan Manager)" class="h-9 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950" />
                                <input v-model="refItem.whatsapp_number" type="text" required placeholder="No. WhatsApp (0812...)" class="h-9 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950" />
                                <input v-model="refItem.email" type="email" required placeholder="Email aktif referensi" class="h-9 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950 sm:col-span-2" />
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-between border-t border-zinc-200 pt-4 dark:border-zinc-800">
                        <button type="button" @click="goToStep(1)" class="h-9 rounded-md border border-zinc-200 px-4 font-medium dark:border-zinc-800">← Kembali</button>
                        <button type="button" @click="goToStep(3)" class="h-9 rounded-md bg-brand px-5 font-semibold text-white hover:bg-brand-hover">Review Lamaran →</button>
                    </div>
                </div>

                <!-- STEP 3: REVIEW & SUBMIT -->
                <div v-show="step === 3" class="space-y-4">
                    <h2 class="text-sm font-semibold">Konfirmasi Pengiriman Lamaran</h2>
                    <dl class="divide-y divide-zinc-200 rounded-md border border-zinc-200 p-4 dark:divide-zinc-800 dark:border-zinc-800">
                        <div class="flex justify-between py-2 first:pt-0"><dt class="text-zinc-500">Posisi</dt><dd class="font-semibold">{{ job.title }}</dd></div>
                        <div class="flex justify-between py-2"><dt class="text-zinc-500">Dokumen CV</dt><dd class="font-medium">{{ form.use_existing_resume ? applicant.resume_filename : (form.resume?.name || 'Belum dipilih') }}</dd></div>
                        <div class="flex justify-between gap-4 py-2"><dt class="shrink-0 text-zinc-500">Alamat Domisili</dt><dd class="text-right font-medium">{{ form.q16 || '-' }}</dd></div>
                        <div class="flex justify-between py-2"><dt class="text-zinc-500">Ekspektasi Gaji</dt><dd class="font-medium tabular-nums">Rp {{ Number(form.q5 || 0).toLocaleString('id-ID') }}</dd></div>
                        <div class="flex justify-between py-2 last:pb-0"><dt class="text-zinc-500">Jumlah Referensi</dt><dd class="font-medium">{{ form.references.length }} kontak</dd></div>
                    </dl>
                    <p class="text-zinc-500">Data yang sudah dikirim tidak dapat diubah kembali. Pastikan seluruh informasi sudah sesuai.</p>
                    <div class="flex justify-between border-t border-zinc-200 pt-4 dark:border-zinc-800">
                        <button type="button" @click="goToStep(2)" class="h-9 rounded-md border border-zinc-200 px-4 font-medium dark:border-zinc-800">← Kembali</button>
                        <button type="submit" :disabled="form.processing" class="h-9 rounded-md bg-brand px-5 font-semibold text-white hover:bg-brand-hover disabled:opacity-60">
                            {{ form.processing ? 'Mengirim...' : 'Kirim Lamaran Sekarang' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </SeekerLayout>
</template>
