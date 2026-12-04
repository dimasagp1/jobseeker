<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2, Lock, FileText, Camera, Crop } from 'lucide-vue-next';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import AvatarCropperModal from '@/Components/AvatarCropperModal.vue';

const props = defineProps({
    isInternalEmployee: { type: Boolean, default: false },
    profileData: { type: Object, required: true },
    isLocked: { type: Boolean, default: false },
    completeness: { type: Number, default: 0 },
});

const tab = ref('biodata');
const avatarInputRef = ref(null);
const cropperOpen = ref(false);
const cropSourceUrl = ref(null);
const cropFileName = ref('avatar.jpg');
const croppedPreviewUrl = ref(null);

const displayAvatarUrl = computed(() => croppedPreviewUrl.value || props.profileData.avatar_url || null);

const bioForm = useForm({
    _method: 'PATCH',
    name: props.profileData.name,
    phone: props.profileData.phone,
    current_job: props.profileData.current_job || '',
    home_location_details: props.profileData.home_location_details,
    address: props.profileData.address,
    date_of_birth: props.profileData.date_of_birth,
    gender: props.profileData.gender,
    linkedin_url: props.profileData.linkedin_url,
    expected_salary: props.profileData.expected_salary,
    about: props.profileData.about,
    avatar: null,
    resume: null,
});

function triggerPickAvatar() {
    if (props.isLocked) return;
    avatarInputRef.value?.click();
}

function onSelectAvatarFile(e) {
    const file = e.target.files?.[0];
    if (!file) return;
    cropFileName.value = file.name || 'avatar.jpg';
    const reader = new FileReader();
    reader.onload = () => {
        cropSourceUrl.value = reader.result;
        cropperOpen.value = true;
    };
    reader.readAsDataURL(file);
    e.target.value = '';
}

function openRecrop() {
    if (props.isLocked || !displayAvatarUrl.value) return;
    cropSourceUrl.value = displayAvatarUrl.value;
    cropFileName.value = 'avatar.jpg';
    cropperOpen.value = true;
}

function handleCropped({ file, previewUrl }) {
    bioForm.avatar = file;
    croppedPreviewUrl.value = previewUrl;
}

const expForm = useForm({ job_title: '', company_name: '', start_date: '', end_date: '', description: '' });
const eduForm = useForm({ institution: '', degree: '', field_of_study: '', start_date: '', end_date: '' });
const skillForm = useForm({ name: '', level: 'intermediate' });

function saveBiodata() {
    bioForm.post('/seeker/profile', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            bioForm.avatar = null;
            bioForm.resume = null;
            croppedPreviewUrl.value = null;
        },
    });
}

function addExp() {
    expForm.post('/seeker/profile/experience', { preserveScroll: true, onSuccess: () => expForm.reset() });
}
function delExp(id) {
    if (confirm('Hapus pengalaman kerja ini?')) router.delete(`/seeker/profile/experience/${id}`, { preserveScroll: true });
}

function addEdu() {
    eduForm.post('/seeker/profile/education', { preserveScroll: true, onSuccess: () => eduForm.reset() });
}
function delEdu(id) {
    if (confirm('Hapus riwayat pendidikan ini?')) router.delete(`/seeker/profile/education/${id}`, { preserveScroll: true });
}

function addSkill() {
    skillForm.post('/seeker/profile/skill', { preserveScroll: true, onSuccess: () => skillForm.reset('name') });
}
function delSkill(id) {
    router.delete(`/seeker/profile/skill/${id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Profil & Portofolio CV" />
    <SeekerLayout>
        <div class="mx-auto max-w-4xl space-y-5 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-zinc-200 pb-4 dark:border-zinc-800">
                <div class="flex items-center gap-3.5">
                    <UserAvatar :src="displayAvatarUrl" :name="bioForm.name || profileData.name" size="lg" />
                    <div>
                        <h1 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                            {{ isInternalEmployee ? 'Profil Karyawan' : 'Profil & Portofolio CV' }}
                        </h1>
                        <p class="mt-0.5 text-zinc-500">
                            {{ isInternalEmployee ? 'Lengkapi foto profil, kontak, jabatan, dan alamat domisili Anda untuk data kepegawaian internal.' : 'Lengkapi foto, ringkasan diri, dan CV PDF untuk dapat melamar lowongan.' }}
                        </p>
                    </div>
                </div>
                <div class="w-40">
                    <div class="flex justify-between text-[11px] font-medium">
                        <span class="text-zinc-500">Kelengkapan</span>
                        <strong class="tabular-nums text-brand-fg">{{ completeness }}%</strong>
                    </div>
                    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
                        <div class="h-full rounded-full bg-brand" :style="{ width: completeness + '%' }" />
                    </div>
                </div>
            </div>

            <div v-if="isLocked" class="flex items-center gap-2 rounded-md border border-amber-200 bg-amber-50 p-3 text-amber-800 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-200">
                <Lock class="h-4 w-4 shrink-0" />
                <span>Profil biodata terkunci sementara karena Anda memiliki lamaran berstatus <strong>Pending</strong>.</span>
            </div>

            <!-- Tabs -->
            <div class="flex gap-1 overflow-x-auto border-b border-zinc-200 pb-2 dark:border-zinc-800">
                <button
                    v-for="t in [
                        { id: 'biodata', label: 'Biodata & CV' },
                        { id: 'experience', label: `Pengalaman (${profileData.experiences.length})` },
                        { id: 'education', label: `Pendidikan (${profileData.educations.length})` },
                        { id: 'skills', label: `Keahlian (${profileData.skills.length})` },
                    ]"
                    :key="t.id"
                    type="button"
                    @click="tab = t.id"
                    class="shrink-0 rounded-md px-3 py-1.5 font-medium transition"
                    :class="tab === t.id ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-950' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-900'"
                >
                    {{ t.label }}
                </button>
            </div>

            <!-- TAB 1: BIODATA & CV -->
            <form v-if="tab === 'biodata'" @submit.prevent="saveBiodata" class="space-y-5 rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                <!-- Interactive Avatar Upload & Crop Strip -->
                <div class="flex flex-col items-start justify-between gap-4 rounded-lg border border-zinc-200 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-900/50 sm:flex-row sm:items-center">
                    <div class="flex items-center gap-4">
                        <UserAvatar :src="displayAvatarUrl" :name="bioForm.name || profileData.name" size="xl" />
                        <div class="space-y-1">
                            <p class="text-sm font-semibold text-zinc-950 dark:text-white">Foto Profil Pelamar</p>
                            <p class="text-[11px] text-zinc-500">
                                Format JPG/PNG/WebP maks 4 MB. Foto akan tampil di profil Anda dan halaman evaluasi HRD.
                            </p>
                            <span
                                v-if="croppedPreviewUrl"
                                class="inline-flex items-center rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300"
                            >
                                Hasil crop siap disimpan — tekan "Simpan Profil"
                            </span>
                            <p v-if="bioForm.errors.avatar" class="text-[11px] font-medium text-rose-600">{{ bioForm.errors.avatar }}</p>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <input
                            ref="avatarInputRef"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            :disabled="isLocked"
                            @change="onSelectAvatarFile"
                            class="hidden"
                        />
                        <button
                            type="button"
                            :disabled="isLocked"
                            @click="triggerPickAvatar"
                            class="inline-flex h-8 items-center gap-1.5 rounded-md bg-brand px-3 font-semibold text-white transition hover:bg-brand-hover disabled:opacity-50"
                        >
                            <Camera class="h-3.5 w-3.5" />
                            <span>{{ displayAvatarUrl ? 'Ganti & Crop Foto' : 'Upload & Crop Foto' }}</span>
                        </button>
                        <button
                            v-if="displayAvatarUrl"
                            type="button"
                            :disabled="isLocked"
                            @click="openRecrop"
                            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-zinc-300 bg-white px-3 font-medium text-zinc-700 hover:bg-zinc-50 disabled:opacity-50 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200"
                        >
                            <Crop class="h-3.5 w-3.5" />
                            <span>Crop Ulang</span>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label class="mb-1 block font-medium">Nama Lengkap</label><input v-model="bioForm.name" :disabled="isLocked" type="text" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900" /></div>
                    <div><label class="mb-1 block font-medium">Nomor Telepon / WhatsApp</label><input v-model="bioForm.phone" :disabled="isLocked" type="text" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900" /></div>
                    <div><label class="mb-1 block font-medium">Kota / Wilayah Domisili</label><input v-model="bioForm.home_location_details" :disabled="isLocked" type="text" placeholder="Contoh: Purbalingga, Jawa Tengah" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900" /></div>
                    <div><label class="mb-1 block font-medium">Tanggal Lahir</label><input v-model="bioForm.date_of_birth" :disabled="isLocked" type="date" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900" /></div>
                    <div v-if="isInternalEmployee"><label class="mb-1 block font-medium">Jabatan / Divisi</label><input v-model="bioForm.current_job" :disabled="isLocked" type="text" placeholder="Contoh: Operator QC" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900" /></div>
                    <div>
                        <label class="mb-1 block font-medium">Jenis Kelamin</label>
                        <select v-model="bioForm.gender" :disabled="isLocked" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                            <option value="">Pilih</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                    <div v-if="!isInternalEmployee"><label class="mb-1 block font-medium">Ekspektasi Gaji (Rp)</label><input v-model="bioForm.expected_salary" :disabled="isLocked" type="number" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900" /></div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-medium">Alamat Domisili</label>
                        <textarea
                            v-model="bioForm.address"
                            :disabled="isLocked"
                            rows="2"
                            placeholder="Alamat tempat tinggal saat ini (Jalan, RT/RW, Desa/Kelurahan, Kecamatan, Kab/Kota, Provinsi)"
                            class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900"
                        />
                        <p v-if="bioForm.errors.address" class="mt-1 text-[11px] font-medium text-rose-600">{{ bioForm.errors.address }}</p>
                    </div>
                    <div class="sm:col-span-2"><label class="mb-1 block font-medium">Ringkasan Diri (Tentang Saya)</label><textarea v-model="bioForm.about" :disabled="isLocked" rows="3" class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900" /></div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-medium">{{ isInternalEmployee ? 'Dokumen CV / Portofolio (Opsional, PDF/DOCX)' : 'Resume / CV (PDF/DOCX)' }}</label>
                        <input type="file" accept=".pdf,.doc,.docx" :disabled="isLocked" @change="bioForm.resume = $event.target.files[0]" class="w-full text-xs text-zinc-500" />
                        <a v-if="profileData.resume_url" :href="profileData.resume_url" target="_blank" class="mt-1 inline-flex items-center gap-1 font-medium text-brand-fg hover:underline">
                            <FileText class="h-3 w-3" /> {{ profileData.resume_filename }}
                        </a>
                    </div>
                </div>
                <div class="flex justify-end border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    <button type="submit" :disabled="isLocked || bioForm.processing" class="h-9 rounded-md bg-brand px-5 font-semibold text-white hover:bg-brand-hover disabled:opacity-50">
                        {{ bioForm.processing ? 'Menyimpan...' : 'Simpan Profil' }}
                    </button>
                </div>

                <AvatarCropperModal
                    :open="cropperOpen"
                    :image-src="cropSourceUrl"
                    :file-name="cropFileName"
                    @close="cropperOpen = false"
                    @cropped="handleCropped"
                />
            </form>

            <!-- TAB 2: EXPERIENCE -->
            <div v-else-if="tab === 'experience'" class="space-y-4">
                <form @submit.prevent="addExp" class="grid grid-cols-1 gap-3 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950 sm:grid-cols-2">
                    <input v-model="expForm.job_title" required placeholder="Jabatan / Posisi" class="h-9 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900" />
                    <input v-model="expForm.company_name" required placeholder="Nama Perusahaan" class="h-9 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900" />
                    <input v-model="expForm.start_date" type="date" required class="h-9 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900" />
                    <input v-model="expForm.end_date" type="date" class="h-9 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900" />
                    <textarea v-model="expForm.description" rows="2" placeholder="Deskripsi singkat tugas..." class="rounded-md border-zinc-300 bg-white px-3 py-2 text-xs dark:border-zinc-700 dark:bg-zinc-900 sm:col-span-2" />
                    <div class="sm:col-span-2 flex justify-end"><button type="submit" class="inline-flex h-8 items-center gap-1 rounded-md bg-brand px-3.5 font-medium text-white"><Plus class="h-3.5 w-3.5" /> Tambah Pengalaman</button></div>
                </form>
                <div class="divide-y divide-zinc-200 rounded-lg border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950">
                    <div v-for="exp in profileData.experiences" :key="exp.id" class="flex items-start justify-between p-4">
                        <div>
                            <p class="font-semibold">{{ exp.job_title }} — {{ exp.company_name }}</p>
                            <p class="text-[11px] text-zinc-500">{{ exp.start_date }} s/d {{ exp.end_date || 'Sekarang' }}</p>
                            <p v-if="exp.description" class="mt-1 text-zinc-600 dark:text-zinc-400">{{ exp.description }}</p>
                        </div>
                        <button type="button" @click="delExp(exp.id)" class="text-zinc-400 hover:text-rose-600"><Trash2 class="h-3.5 w-3.5" /></button>
                    </div>
                    <p v-if="!profileData.experiences.length" class="p-6 text-center text-zinc-500">Belum ada pengalaman kerja.</p>
                </div>
            </div>

            <!-- TAB 3: EDUCATION -->
            <div v-else-if="tab === 'education'" class="space-y-4">
                <form @submit.prevent="addEdu" class="grid grid-cols-1 gap-3 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950 sm:grid-cols-2">
                    <input v-model="eduForm.institution" required placeholder="Nama Institusi / Kampus" class="h-9 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900" />
                    <input v-model="eduForm.degree" required placeholder="Jenjang (mis. S1 / D3 / SMA)" class="h-9 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900" />
                    <input v-model="eduForm.field_of_study" placeholder="Jurusan / Program Studi" class="h-9 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900 sm:col-span-2" />
                    <input v-model="eduForm.start_date" type="date" required class="h-9 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900" />
                    <input v-model="eduForm.end_date" type="date" class="h-9 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900" />
                    <div class="sm:col-span-2 flex justify-end"><button type="submit" class="inline-flex h-8 items-center gap-1 rounded-md bg-brand px-3.5 font-medium text-white"><Plus class="h-3.5 w-3.5" /> Tambah Pendidikan</button></div>
                </form>
                <div class="divide-y divide-zinc-200 rounded-lg border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950">
                    <div v-for="edu in profileData.educations" :key="edu.id" class="flex items-start justify-between p-4">
                        <div>
                            <p class="font-semibold">{{ edu.degree }} · {{ edu.institution }}</p>
                            <p class="text-[11px] text-zinc-500">{{ edu.field_of_study }} · {{ edu.start_date }} s/d {{ edu.end_date || 'Sekarang' }}</p>
                        </div>
                        <button type="button" @click="delEdu(edu.id)" class="text-zinc-400 hover:text-rose-600"><Trash2 class="h-3.5 w-3.5" /></button>
                    </div>
                    <p v-if="!profileData.educations.length" class="p-6 text-center text-zinc-500">Belum ada riwayat pendidikan.</p>
                </div>
            </div>

            <!-- TAB 4: SKILLS -->
            <div v-else class="space-y-4">
                <form @submit.prevent="addSkill" class="flex flex-wrap gap-2 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                    <input v-model="skillForm.name" required placeholder="Nama keahlian (mis. Laravel, Excel, GMP)" class="h-9 flex-1 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900" />
                    <select v-model="skillForm.level" class="h-9 rounded-md border-zinc-300 bg-white px-3 text-xs dark:border-zinc-700 dark:bg-zinc-900">
                        <option value="beginner">Pemula</option>
                        <option value="intermediate">Menengah</option>
                        <option value="advanced">Mahir</option>
                        <option value="expert">Ahli</option>
                    </select>
                    <button type="submit" class="inline-flex h-9 items-center gap-1 rounded-md bg-brand px-4 font-medium text-white"><Plus class="h-3.5 w-3.5" /> Tambah</button>
                </form>
                <div class="flex flex-wrap gap-2 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                    <span v-for="s in profileData.skills" :key="s.id" class="inline-flex items-center gap-1.5 rounded-md border border-zinc-200 bg-zinc-50 px-2.5 py-1 font-medium dark:border-zinc-800 dark:bg-zinc-900">
                        <span>{{ s.name }}</span>
                        <span class="text-zinc-400">· {{ s.level }}</span>
                        <button type="button" @click="delSkill(s.id)" class="ml-0.5 text-zinc-400 hover:text-rose-600" title="Hapus keahlian">&times;</button>
                    </span>
                    <span v-if="!profileData.skills.length" class="text-zinc-500">Belum ada keahlian ditambahkan.</span>
                </div>
            </div>
        </div>
    </SeekerLayout>
</template>
