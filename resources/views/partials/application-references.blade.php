<div class="mt-4 pt-4 border-top">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h6 class="fw-bold text-dark mb-1">
                <i class="fas fa-user-tie text-primary me-2"></i>Referensi Kerja
            </h6>
            <p class="text-muted small mb-0">Daftar kontak referensi kerja yang dicantumkan pelamar pada kuesioner.</p>
        </div>
        @if($references->isNotEmpty())
            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-bold">
                {{ $references->count() }} Referensi
            </span>
        @endif
    </div>

    @if($references->isNotEmpty())
        <div class="row g-3">
            @foreach($references as $index => $reference)
                @php
                    $typeLabel = $reference->referenceType?->name ?? $reference->reference_type_name;
                    $waUrl = $reference->whatsapp_url;
                @endphp
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100" style="border-radius: 16px; background: #f8fafc; border: 1px solid #e2e8f0 !important;">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start mb-3 gap-2">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0 bg-white shadow-sm d-flex align-items-center justify-content-center rounded-3 me-3" style="width: 42px; height: 42px;">
                                        <i class="fas fa-id-badge text-primary"></i>
                                    </div>
                                    <div>
                                        <div class="text-uppercase fw-bold text-muted" style="font-size: 0.65rem; letter-spacing: 0.8px;">
                                            Referensi #{{ $index + 1 }}
                                        </div>
                                        <div class="fw-bold text-dark">{{ $typeLabel ?: '-' }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-white p-3 rounded-4 border border-light shadow-sm">
                                <div class="mb-2 pb-2 border-bottom">
                                    <div class="text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">Nama Lengkap Referensi Kerja</div>
                                    <div class="fw-bold text-dark">{{ $reference->full_name }}</div>
                                </div>

                                <div class="mb-2 pb-2 border-bottom">
                                    <div class="text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">Hubungan</div>
                                    <div class="text-secondary fw-semibold small">{{ $reference->relationship }}</div>
                                </div>

                                <div class="mb-2 pb-2 border-bottom d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">No WhatsApp</div>
                                        <div class="text-dark fw-semibold small">{{ $reference->whatsapp_number }}</div>
                                    </div>
                                    @if($waUrl)
                                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success rounded-pill px-3 fw-bold">
                                            <i class="fab fa-whatsapp me-1"></i> Chat
                                        </a>
                                    @endif
                                </div>

                                <div>
                                    <div class="text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">Email Aktif</div>
                                    <a href="mailto:{{ $reference->email }}" class="text-primary fw-semibold small text-decoration-none text-break">
                                        <i class="far fa-envelope me-1"></i>{{ $reference->email }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="text-center py-4 border rounded-4 bg-light" style="border-style: dashed !important;">
            <i class="fas fa-user-friends fa-2x text-muted opacity-25 mb-2"></i>
            <p class="small text-muted mb-0">Belum ada data referensi kerja yang tercatat pada lamaran ini.</p>
        </div>
    @endif
</div>

