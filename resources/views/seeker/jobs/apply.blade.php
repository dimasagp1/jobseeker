@extends('layouts.seeker')

@section('content')
@php
    $oldReferences = old('references');
    if (!is_array($oldReferences) || count($oldReferences) === 0) {
        $oldReferences = [[]];
    } else {
        $oldReferences = array_values($oldReferences);
    }

    $initialStep = 1;
    if ($errors->any()) {
        $initialStep = $errors->hasAny(['resume', 'cover_letter_file']) ? 1 : 2;
    }
@endphp

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="d-flex justify-content-between mb-5 position-relative">
                <div class="step-item text-center">
                    <div class="step-circle {{ $initialStep >= 1 ? 'active' : '' }}" id="dot-1">1</div>
                    <div class="small fw-bold mt-2">Pilih Dokumen</div>
                </div>
                <div class="step-item text-center">
                    <div class="step-circle {{ $initialStep >= 2 ? 'active' : '' }}" id="dot-2">2</div>
                    <div class="small fw-bold mt-2">Pertanyaan</div>
                </div>
                <div class="step-item text-center">
                    <div class="step-circle {{ $initialStep >= 3 ? 'active' : '' }}" id="dot-3">3</div>
                    <div class="small fw-bold mt-2">Review & Kirim</div>
                </div>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4 p-4">
                    <h6 class="fw-bold mb-2"><i class="fas fa-exclamation-triangle me-2"></i>Mohon periksa kembali isian formulir Anda:</h6>
                    <ul class="mb-0 small">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('seeker.jobs.apply.submit', $job) }}" method="POST" enctype="multipart/form-data" id="multiStepForm">
                @csrf

                <div class="step-content {{ $initialStep !== 1 ? 'd-none' : '' }}" id="step-1">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                        <div class="card-body p-4 p-lg-5">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h5 class="fw-bold mb-0">Lengkapi Dokumen</h5>
                                <a href="{{ route('seeker.profile.edit') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                    <i class="fas fa-user-edit me-1"></i> Perbarui Profil Utama
                                </a>
                            </div>

                            <div class="alert alert-light border-0 small mb-4 py-3 px-4 rounded-3">
                                <i class="fas fa-info-circle text-primary me-2"></i>
                                Data identitas diambil dari profil Anda. Pastikan data sudah benar sebelum melanjutkan.
                            </div>

                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label-custom">NAMA LENGKAP</label>
                                    <input type="text" class="form-control input-custom bg-light" value="{{ $user->name }}" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label-custom">ALAMAT EMAIL</label>
                                    <input type="text" class="form-control input-custom bg-light" value="{{ $user->email }}" readonly>
                                </div>

                                <div class="col-12">
                                    <label class="form-label-custom">RESUMÉ / CV (PDF, DOCX, RTF)</label>

                                    @if($profile?->resume_path)
                                    <div class="card border-0 bg-light mb-3 rounded-4">
                                        <div class="card-body d-flex align-items-center p-3">
                                            <div class="icon-box bg-white text-primary me-3 shadow-sm">
                                                <i class="fas fa-file-alt"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <p class="small fw-bold mb-0 text-dark">Gunakan resume dari profil Anda</p>
                                                <span class="extra-small text-muted">{{ $profile->resume_filename ?? 'CV_Terunggah.pdf' }}</span>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="use_existing_resume" value="1" id="useExisting" checked>
                                            </div>
                                        </div>
                                    </div>
                                    @endif

                                    <div id="new-upload-area" class="{{ $profile?->resume_path ? 'd-none' : '' }}">
                                        <div class="upload-area p-4 text-center rounded-4 border-dashed" id="dropzone-resume">
                                            <input type="file" name="resume" class="form-control d-none" id="resumeFile" {{ $profile?->resume_path ? '' : 'required' }}>
                                            <label for="resumeFile" class="mb-0 cursor-pointer">
                                                <i class="fas fa-cloud-upload-alt fa-2x text-primary mb-2"></i>
                                                <p class="small mb-0 fw-bold">Klik untuk unggah file baru</p>
                                                <span class="text-muted extra-small">Maksimal 5MB</span>
                                            </label>
                                        </div>
                                        <div id="file-name-display" class="mt-2 small text-primary fw-bold d-none text-center"></div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label-custom">SURAT LAMARAN (COVER LETTER) <span class="text-muted fw-normal text-transform-none" style="text-transform: none;">(Opsional)</span></label>
                                    <input type="file" name="cover_letter_file" class="form-control input-custom">
                                </div>
                            </div>

                            <div class="mt-5 text-end">
                                <button type="button" class="btn btn-primary px-5 py-2 rounded-pill fw-bold" onclick="nextStep(2)">
                                    Lanjut <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="step-content {{ $initialStep !== 2 ? 'd-none' : '' }}" id="step-2">
                    <div class="card border-0 shadow-sm rounded-4 p-4 p-lg-5">
                        <div class="mb-5 border-bottom pb-3">
                            <h5 class="fw-bold mb-1">Kuesioner Pra-Seleksi</h5>
                            <p class="text-muted small">Jawablah pertanyaan berikut dengan jujur. Jawaban Anda akan membantu HRD mengenal Anda lebih baik sebelum tahap wawancara.</p>
                        </div>
                        
                        <div class="row g-4">
                            <div class="col-12">
                                <label class="form-label-custom">Pertanyaan 1</label>
                                <p class="text-dark fw-semibold mb-2">Apakah Anda menyatakan bahwa seluruh informasi profil dan dokumen yang Anda lampirkan adalah benar?</p>
                                <select name="q1" class="form-select input-custom" required>
                                    <option value="" disabled {{ old('q1') ? '' : 'selected' }}>Pilih jawaban...</option>
                                    <option value="Ya" {{ old('q1') === 'Ya' ? 'selected' : '' }}>Ya, saya menyatakan benar dan dapat dipertanggungjawabkan</option>
                                    <option value="Tidak" {{ old('q1') === 'Tidak' ? 'selected' : '' }}>Tidak</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label-custom">Pertanyaan 2</label>
                                <p class="text-dark fw-semibold mb-2">Apakah Anda bersedia untuk bekerja penuh waktu (full-time) di kantor kami?</p>
                                <select name="q2" class="form-select input-custom" required>
                                    <option value="" disabled {{ old('q2') ? '' : 'selected' }}>Pilih jawaban...</option>
                                    <option value="Ya" {{ old('q2') === 'Ya' ? 'selected' : '' }}>Ya, saya bersedia</option>
                                    <option value="Tidak" {{ old('q2') === 'Tidak' ? 'selected' : '' }}>Tidak, saya mencari remote/part-time</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label-custom">Pertanyaan 3</label>
                                <p class="text-dark fw-semibold mb-2">Jika Anda tinggal di luar kota, apakah Anda bersedia untuk melakukan relokasi secara mandiri?</p>
                                <select name="q3" class="form-select input-custom" required>
                                    <option value="" disabled {{ old('q3') ? '' : 'selected' }}>Pilih jawaban...</option>
                                    <option value="Ya" {{ old('q3') === 'Ya' ? 'selected' : '' }}>Ya, saya bersedia (atau sudah berdomisili sama)</option>
                                    <option value="Tidak" {{ old('q3') === 'Tidak' ? 'selected' : '' }}>Tidak bersedia</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label-custom">Pertanyaan 4</label>
                                <p class="text-dark fw-semibold mb-2">Apakah Anda memiliki kendaraan pribadi untuk mendukung mobilitas kerja?</p>
                                <select name="q4" class="form-select input-custom" required>
                                    <option value="" disabled {{ old('q4') ? '' : 'selected' }}>Pilih jawaban...</option>
                                    <option value="Ya" {{ old('q4') === 'Ya' ? 'selected' : '' }}>Ya, saya memiliki kendaraan pribadi</option>
                                    <option value="Tidak" {{ old('q4') === 'Tidak' ? 'selected' : '' }}>Tidak memiliki</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label-custom">Pertanyaan 5</label>
                                <p class="text-dark fw-semibold mb-2">Berapa ekspektasi gaji bulanan (Take Home Pay) yang Anda harapkan?</p>
                                <div class="input-group">
                                    <span class="input-group-text border-0 bg-light" style="border-radius: 12px 0 0 12px;">Rp</span>
                                    <input type="number" name="q5" class="form-control input-custom" style="border-radius: 0 12px 12px 0;" placeholder="Contoh: 5000000" value="{{ old('q5') }}" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label-custom">Pertanyaan 6</label>
                                <p class="text-dark fw-semibold mb-2">Beri nilai (1-10) untuk tingkat keahlian teknis Anda yang paling relevan dengan posisi ini.</p>
                                <div class="d-flex align-items-center gap-3 mt-3">
                                    <input type="range" name="q6" class="form-range flex-grow-1" min="1" max="10" step="1" id="q6Range" value="{{ old('q6', 5) }}" required>
                                    <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 45px; height: 45px; font-size: 1.2rem; font-weight: bold;" id="q6Val">{{ old('q6', 5) }}</div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label-custom">Pertanyaan 7</label>
                                <p class="text-dark fw-semibold mb-2">Kapan tanggal tercepat Anda bisa mulai bekerja jika Anda diterima?</p>
                                <input type="date" name="q15" class="form-control input-custom" value="{{ old('q15') }}" required>
                            </div>

                            <div class="col-12 mt-5">
                                <h6 class="fw-bold mb-3 border-bottom pb-2">Bagian II: Penilaian Karakter & Esai Singkat</h6>
                            </div>

                            <div class="col-12">
                                <label class="form-label-custom">Pertanyaan 8</label>
                                <p class="text-dark fw-semibold mb-2">Ceritakan satu pencapaian terbesar dalam karier/pendidikan Anda sejauh ini.</p>
                                <textarea name="q7" class="form-control input-custom" rows="3" required placeholder="Jelaskan secara singkat apa yang Anda capai dan bagaimana cara Anda meraihnya...">{{ old('q7') }}</textarea>
                            </div>

                            <div class="col-12">
                                <label class="form-label-custom">Pertanyaan 9</label>
                                <p class="text-dark fw-semibold mb-2">Sebutkan satu keahlian spesifik yang membuat Anda merasa paling cocok untuk posisi ini.</p>
                                <input type="text" name="q8" class="form-control input-custom" value="{{ old('q8') }}" required placeholder="Contoh: Saya mahir menggunakan framework Laravel untuk membangun API yang cepat.">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label-custom">Pertanyaan 10</label>
                                <p class="text-dark fw-semibold mb-2">Bagaimana preferensi gaya kerja Anda sehari-hari?</p>
                                <select name="q9" class="form-select input-custom" required>
                                    <option value="" disabled {{ old('q9') ? '' : 'selected' }}>Pilih jawaban...</option>
                                    <option value="Mandiri" {{ old('q9') === 'Mandiri' ? 'selected' : '' }}>Saya lebih produktif bekerja secara mandiri</option>
                                    <option value="Kolaborasi Tim" {{ old('q9') === 'Kolaborasi Tim' ? 'selected' : '' }}>Saya lebih suka berkolaborasi dalam tim</option>
                                    <option value="Fleksibel" {{ old('q9') === 'Fleksibel' ? 'selected' : '' }}>Saya bisa beradaptasi dengan keduanya</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label-custom">Pertanyaan 11</label>
                                <p class="text-dark fw-semibold mb-2">Deskripsikan budaya atau lingkungan kerja yang paling memotivasi Anda.</p>
                                <input type="text" name="q10" class="form-control input-custom" value="{{ old('q10') }}" required placeholder="Contoh: Lingkungan yang terbuka, transparan, dan minim birokrasi kaku.">
                            </div>

                            <div class="col-12">
                                <label class="form-label-custom">Pertanyaan 12</label>
                                <p class="text-dark fw-semibold mb-2">Bagaimana cara Anda menyikapi kritik atau masukan negatif dari atasan Anda?</p>
                                <textarea name="q11" class="form-control input-custom" rows="2" required placeholder="Tuliskan jawaban Anda di sini...">{{ old('q11') }}</textarea>
                            </div>

                            <div class="col-12">
                                <label class="form-label-custom">Pertanyaan 13</label>
                                <p class="text-dark fw-semibold mb-2">Ceritakan pengalaman Anda saat harus menghadapi perbedaan pendapat dalam sebuah tim.</p>
                                <textarea name="q12" class="form-control input-custom" rows="3" required placeholder="Bagaimana situasinya dan bagaimana Anda menyelesaikannya?">{{ old('q12') }}</textarea>
                            </div>

                            <div class="col-12">
                                <label class="form-label-custom">Pertanyaan 14</label>
                                <p class="text-dark fw-semibold mb-2">Mengapa Anda tertarik melamar di perusahaan kami?</p>
                                <textarea name="q13" class="form-control input-custom" rows="2" required placeholder="Apa yang membuat Anda memilih kami dibandingkan perusahaan lain?">{{ old('q13') }}</textarea>
                            </div>

                            <div class="col-12">
                                <label class="form-label-custom">Pertanyaan 15</label>
                                <p class="text-dark fw-semibold mb-2">Di mana Anda melihat diri Anda (target karier) dalam 1-3 tahun ke depan?</p>
                                <input type="text" name="q14" class="form-control input-custom" value="{{ old('q14') }}" required placeholder="Contoh: Saya ingin menjadi Senior Developer yang memimpin tim kecil.">
                            </div>

                            <div class="col-12 mt-5">
                                <div class="border-bottom pb-2">
                                    <h6 class="fw-bold mb-1">Bagian III: Referensi Kerja <span class="text-danger">*</span></h6>
                                    <p class="text-muted small mb-0">Wajib mencantumkan minimal 1 referensi kerja. Pilih jenis referensi terlebih dahulu untuk mengisi detail kontak, dan klik <strong>+ Tambah Referensi</strong> jika ingin menambahkan lebih dari satu orang.</p>
                                </div>
                            </div>

                            <div class="col-12">
                                @if($referenceTypes->isEmpty())
                                    <div class="alert alert-warning border-0 rounded-3 small mb-0">
                                        <i class="fas fa-exclamation-circle me-2"></i> Master data jenis referensi belum tersedia. Hubungi administrator portal untuk mengaktifkan minimal satu jenis referensi.
                                    </div>
                                @else
                                    <div id="references-container">
                                        @foreach($oldReferences as $refIndex => $refData)
                                            @include('seeker.jobs.partials.reference-item', [
                                                'index' => $refIndex,
                                                'ref' => is_array($refData) ? $refData : [],
                                                'referenceTypes' => $referenceTypes,
                                                'totalCount' => count($oldReferences),
                                            ])
                                        @endforeach
                                    </div>

                                    <template id="reference-item-template">
                                        @include('seeker.jobs.partials.reference-item', [
                                            'index' => '__INDEX__',
                                            'ref' => [],
                                            'referenceTypes' => $referenceTypes,
                                            'totalCount' => 2,
                                        ])
                                    </template>

                                    <button type="button" id="add-reference-btn" class="btn btn-outline-primary rounded-pill px-4 fw-bold mt-2">
                                        <i class="fas fa-plus me-1"></i> Tambah Referensi
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex justify-content-between mt-5 border-top pt-4">
                            <button type="button" class="btn btn-light px-4 rounded-3 fw-bold" onclick="nextStep(1)"><i class="fas fa-arrow-left me-2"></i> Kembali</button>
                            <button type="button" class="btn btn-primary px-5 rounded-3 fw-bold" onclick="nextStep(3)">Lanjut ke Review <i class="fas fa-arrow-right ms-2"></i></button>
                        </div>
                    </div>
                </div>

                <div class="step-content d-none" id="step-3">
                    <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                        <i class="fas fa-file-signature fa-3x text-success mb-3"></i>
                        <h5 class="fw-bold">Review Lamaran</h5>
                        <p class="text-muted small">Silakan periksa kembali semua dokumen dan jawaban Anda. Data yang sudah dikirim tidak dapat diubah kembali.</p>
                        <div class="alert alert-info py-2 small mb-4">
                            Semua pertanyaan kuesioner (q1 s/d q15) dan data Referensi Kerja telah terisi.
                        </div>
                        <div id="review-references-summary" class="text-start mb-4"></div>
                        <div class="d-flex justify-content-center gap-3">
                            <button type="button" class="btn btn-light px-4 fw-bold" onclick="nextStep(2)">Cek Jawaban</button>
                            <button type="submit" class="btn btn-success px-5 fw-bold shadow-sm">Kirim Lamaran Sekarang</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .step-circle {
        width: 45px;
        height: 45px;
        line-height: 45px;
        background: #e9ecef;
        border-radius: 50%;
        display: inline-block;
        color: #adb5bd;
        font-weight: bold;
        border: 3px solid #fff;
        box-shadow: 0 0 0 1px #e9ecef;
    }

    .step-circle.active {
        background: #0d6efd;
        color: white;
        box-shadow: 0 0 0 1px #0d6efd;
    }

    .input-custom {
        border-radius: 12px;
        border: 1px solid #f1f3f5;
        padding: 12px;
        font-size: 0.9rem;
        background-color: #fcfcfc;
    }

    .form-control.input-custom::placeholder,
    .input-custom::placeholder {
        color: #94a3b8;
        opacity: 0.55;
        font-weight: 400;
    }

    [data-bs-theme='dark'] .form-control.input-custom::placeholder,
    [data-bs-theme='dark'] .input-custom::placeholder {
        color: #94a3b8;
        opacity: 0.45;
    }

    .form-label-custom {
        font-size: 0.7rem;
        font-weight: 800;
        color: #adb5bd;
        letter-spacing: 0.05rem;
        margin-bottom: 0.5rem;
        text-transform: uppercase;
    }
</style>

<script>
    /**
     * Fungsi navigasi antar step dengan validasi otomatis
     */
    function nextStep(step) {
        // Ambil container step yang sedang aktif saat ini
        const currentStepDiv = document.querySelector('.step-content:not(.d-none)');
        const currentStepNum = Number(currentStepDiv.id.replace('step-', ''));

        // Hanya validasi saat maju ke step berikutnya
        if (step > currentStepNum) {
            const inputs = currentStepDiv.querySelectorAll('input[required], select[required], textarea[required]');
            let firstInvalid = null;

            inputs.forEach(input => {
                if (input.disabled) return;
                if (!input.checkValidity() && !firstInvalid) {
                    firstInvalid = input;
                }
            });

            if (firstInvalid) {
                firstInvalid.reportValidity();
                firstInvalid.focus();
                return;
            }
        }

        // Jika masuk ke Step 3, perbarui ringkasan Referensi Kerja
        if (step === 3) {
            renderReferencesSummary();
        }

        // Jika valid, sembunyikan semua step dan tampilkan step tujuan
        document.querySelectorAll('.step-content').forEach(el => el.classList.add('d-none'));
        document.getElementById('step-' + step).classList.remove('d-none');

        // Update indikator lingkaran (progress bar)
        document.querySelectorAll('.step-circle').forEach((el, idx) => {
            el.classList.toggle('active', (idx + 1) <= step);
        });

        // Scroll kembali ke atas halaman agar user melihat dari awal step baru
        window.scrollTo(0, 0);
    }

    /**
     * Logika Repeater & Conditional Fields untuk Referensi Kerja
     */
    const referencesContainer = document.getElementById('references-container');
    const referenceTemplate = document.getElementById('reference-item-template');
    const addReferenceBtn = document.getElementById('add-reference-btn');

    function toggleReferenceFields(card) {
        const select = card.querySelector('.reference-type-select');
        const detailWrapper = card.querySelector('.reference-detail-fields');
        if (!select || !detailWrapper) return;

        const hasSelection = select.value !== '';
        detailWrapper.classList.toggle('d-none', !hasSelection);

        detailWrapper.querySelectorAll('input, select, textarea').forEach(field => {
            field.disabled = !hasSelection;
            field.required = hasSelection;
        });
    }

    function reindexReferences() {
        if (!referencesContainer) return;

        const items = referencesContainer.querySelectorAll('.reference-item');
        items.forEach((card, index) => {
            card.dataset.index = index;
            const numBadge = card.querySelector('.reference-number');
            if (numBadge) numBadge.textContent = index + 1;

            card.querySelectorAll('[data-field]').forEach(el => {
                el.name = `references[${index}][${el.dataset.field}]`;
            });

            const removeBtn = card.querySelector('.btn-remove-reference');
            if (removeBtn) {
                removeBtn.classList.toggle('d-none', items.length <= 1);
            }
        });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function renderReferencesSummary() {
        const summaryEl = document.getElementById('review-references-summary');
        if (!summaryEl || !referencesContainer) return;

        const items = referencesContainer.querySelectorAll('.reference-item');
        if (items.length === 0) {
            summaryEl.innerHTML = '';
            return;
        }

        let html = '<div class="border rounded-4 p-3 bg-light"><div class="small fw-bold text-uppercase text-muted mb-2"><i class="fas fa-user-tie me-1 text-primary"></i> Ringkasan Referensi Kerja (' + items.length + ')</div><div class="row g-2">';
        items.forEach((card, idx) => {
            const select = card.querySelector('.reference-type-select');
            const typeText = select && select.selectedIndex > 0 ? select.options[select.selectedIndex].text : '-';
            const fullName = card.querySelector('[data-field="full_name"]')?.value || '-';
            const relationship = card.querySelector('[data-field="relationship"]')?.value || '-';
            const whatsapp = card.querySelector('[data-field="whatsapp_number"]')?.value || '-';
            const email = card.querySelector('[data-field="email"]')?.value || '-';

            html += `
                <div class="col-md-6">
                    <div class="bg-white border rounded-3 p-3 h-100 small">
                        <div class="fw-bold text-primary mb-1">#${idx + 1} · ${escapeHtml(typeText)}</div>
                        <div class="fw-bold text-dark">${escapeHtml(fullName)}</div>
                        <div class="text-muted mb-2">${escapeHtml(relationship)}</div>
                        <div class="text-secondary"><i class="fab fa-whatsapp text-success me-1"></i> ${escapeHtml(whatsapp)}</div>
                        <div class="text-secondary"><i class="far fa-envelope text-primary me-1"></i> ${escapeHtml(email)}</div>
                    </div>
                </div>
            `;
        });
        html += '</div></div>';
        summaryEl.innerHTML = html;
    }

    if (referencesContainer) {
        referencesContainer.querySelectorAll('.reference-item').forEach(card => {
            toggleReferenceFields(card);
        });
        reindexReferences();

        referencesContainer.addEventListener('change', function(event) {
            const select = event.target.closest('.reference-type-select');
            if (!select) return;
            const card = select.closest('.reference-item');
            if (card) {
                toggleReferenceFields(card);
            }
        });

        referencesContainer.addEventListener('click', function(event) {
            const removeBtn = event.target.closest('.btn-remove-reference');
            if (!removeBtn) return;

            const items = referencesContainer.querySelectorAll('.reference-item');
            if (items.length <= 1) return;

            const card = removeBtn.closest('.reference-item');
            if (card) {
                card.remove();
                reindexReferences();
            }
        });
    }

    if (addReferenceBtn && referencesContainer && referenceTemplate) {
        addReferenceBtn.addEventListener('click', function() {
            const nextIndex = referencesContainer.querySelectorAll('.reference-item').length;
            const wrapper = document.createElement('div');
            wrapper.innerHTML = referenceTemplate.innerHTML.replace(/__INDEX__/g, String(nextIndex));
            const newCard = wrapper.firstElementChild;
            if (!newCard) return;

            referencesContainer.appendChild(newCard);
            toggleReferenceFields(newCard);
            reindexReferences();
        });
    }

    /**
     * Logika Input Range untuk Pertanyaan Skala Keahlian (q6)
     */
    const q6Range = document.getElementById('q6Range');
    const q6Val = document.getElementById('q6Val');
    if (q6Range && q6Val) {
        q6Range.addEventListener('input', () => {
            q6Val.textContent = q6Range.value;
        });
    }

    /**
     * Logika Toggle Resume: Antara pakai file profil atau upload baru
     */
    document.getElementById('useExisting')?.addEventListener('change', function() {
        const uploadArea = document.getElementById('new-upload-area');
        const resumeInput = document.getElementById('resumeFile');

        if (this.checked) {
            // Sembunyikan area upload dan matikan kewajiban mengisi file
            uploadArea.classList.add('d-none');
            resumeInput.required = false;
        } else {
            // Tampilkan area upload dan wajibkan user memilih file
            uploadArea.classList.remove('d-none');
            resumeInput.required = true;
        }
    });

    /**
     * Menampilkan nama file yang dipilih pada area upload
     */
    const resumeFileInput = document.getElementById('resumeFile');
    if (resumeFileInput) {
        resumeFileInput.addEventListener('change', function() {
            const display = document.getElementById('file-name-display');
            if (this.files.length > 0) {
                display.textContent = "File terpilih: " + this.files[0].name;
                display.classList.remove('d-none');
            }
        });
    }

    /**
     * Menampilkan nama file untuk Surat Lamaran (Cover Letter)
     */
    const clFileInput = document.querySelector('input[name="cover_letter_file"]');
    if (clFileInput) {
        clFileInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                // Menambahkan feedback visual sederhana bahwa file sudah masuk
                this.classList.add('is-valid');
            }
        });
    }

    /**
     * Indikator Progres Loading saat Mengirim Lamaran & Email
     */
    document.getElementById('multiStepForm')?.addEventListener('submit', function() {
        const overlay = document.getElementById('email-loading-overlay');
        if (overlay) {
            overlay.classList.remove('d-none');
            overlay.style.display = 'flex';
        }
        const submitBtn = this.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Mengirim...';
        }
    });
</script>

<style>
    .pulse-loader-dots {
        display: flex;
        align-items: center;
        gap: 12px;
        height: 60px;
    }
    .pulse-loader-dots .dot {
        width: 18px;
        height: 18px;
        background-color: #3b82f6;
        border-radius: 50%;
        display: inline-block;
        animation: pulse-bounce 1.4s infinite ease-in-out both;
        box-shadow: 0 0 14px rgba(59, 130, 246, 0.7);
    }
    .pulse-loader-dots .dot-1 { animation-delay: -0.32s; background-color: #2563eb; }
    .pulse-loader-dots .dot-2 { animation-delay: -0.16s; background-color: #3b82f6; }
    .pulse-loader-dots .dot-3 { animation-delay: 0s; background-color: #60a5fa; }

    @keyframes pulse-bounce {
        0%, 80%, 100% { 
            transform: scale(0.5);
            opacity: 0.3;
        } 
        40% { 
            transform: scale(1.3);
            opacity: 1;
        }
    }

    .checkmark-circle-icon {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #10b981, #059669);
        color: #ffffff;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 38px;
        box-shadow: 0 12px 30px rgba(16, 185, 129, 0.45);
        animation: pop-checkmark 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
    }

    @keyframes pop-checkmark {
        0% { transform: scale(0) rotate(-45deg); opacity: 0; }
        70% { transform: scale(1.15) rotate(10deg); opacity: 1; }
        100% { transform: scale(1) rotate(0deg); opacity: 1; }
    }
</style>

{{-- MODAL / OVERLAY LOADING PENGIRIMAN EMAIL KREATIF --}}
<div id="email-loading-overlay" class="d-none" style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(15, 23, 42, 0.88); z-index: 99999; backdrop-filter: blur(8px); display: flex; align-items: center; justify-content: center; color: #fff; text-align: center;">
    <div style="background: rgba(30, 41, 59, 0.95); border: 1px solid rgba(255,255,255,0.18); border-radius: 24px; padding: 40px 35px; max-width: 450px; width: 90%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.6);">
        
        {{-- State 1: Animated Bouncing Dots --}}
        <div id="loader-state-processing">
            <div class="d-flex justify-content-center align-items-center mb-4">
                <div class="pulse-loader-dots">
                    <span class="dot dot-1"></span>
                    <span class="dot dot-2"></span>
                    <span class="dot dot-3"></span>
                </div>
            </div>
            <h5 class="fw-bold mb-2 text-white" id="loading-overlay-title">Mengirimkan Lamaran & Email...</h5>
            <p class="text-white-50 small mb-0" id="loading-overlay-desc">Mohon tunggu sebentar, data lamaran dan berkas Anda sedang diproses serta email konfirmasi sedang dikirimkan ke email Anda.</p>
        </div>

        {{-- State 2: Checkmark Icon Success --}}
        <div id="loader-state-success" class="d-none">
            <div class="d-flex justify-content-center mb-3">
                <div class="checkmark-circle-icon">
                    <i class="fas fa-check"></i>
                </div>
            </div>
            <h4 class="fw-bold text-white mb-2">Lamaran Berhasil Terkirim!</h4>
            <p class="text-white-50 small mb-0">Email konfirmasi telah dikirimkan ke kotak masuk Anda.</p>
        </div>

    </div>
</div>
@endsection