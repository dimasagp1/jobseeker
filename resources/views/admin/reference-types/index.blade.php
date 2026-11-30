@extends('layouts.admin')

@section('title', 'Jenis Referensi Kerja')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Jenis Referensi</li>
@endsection

@section('content')
<style>
    :root {
        --slate-50: #f8fafc;
        --slate-100: #f1f5f9;
        --slate-200: #e2e8f0;
        --slate-600: #475569;
        --text-heading: #1e293b;
        --brand-primary: #0d6efd;
    }
    .main-card {
        border-radius: 16px;
        border: 1px solid var(--slate-200);
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        background: #fff;
        overflow: hidden;
    }
    .card-header-custom {
        background: #fff;
        padding: 24px;
        border-bottom: 1px solid var(--slate-100);
    }
    .table-modern thead th {
        background-color: var(--slate-50);
        color: var(--slate-600);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 700;
        border-top: none;
        padding: 16px 24px;
    }
    .table-modern tbody td {
        padding: 18px 24px;
        vertical-align: middle;
        color: #334155;
        font-size: 0.95rem;
        border-bottom: 1px solid var(--slate-50);
    }
    .table-modern tbody tr:hover {
        background-color: #f8fafc;
    }
    .badge-soft {
        padding: 6px 12px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.75rem;
        display: inline-flex;
        align-items: center;
    }
    .badge-soft-success { background: #ecfdf5; color: #059669; border: 1px solid #d1fae5; }
    .badge-soft-secondary { background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0; }
    .btn-action {
        width: 32px;
        height: 32px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        transition: all 0.2s;
    }
    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
    }
    .count-indicator {
        background: #f0f9ff;
        color: var(--brand-primary);
        padding: 6px 12px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 0.85rem;
        border: 1px solid #e0f2fe;
        display: inline-block;
        min-width: 40px;
    }
</style>

<div class="container-fluid pb-5">
    <div class="main-card">
        <div class="card-header-custom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="p-3 rounded-circle d-none d-md-flex align-items-center justify-content-center" style="background: #eef2ff; color: #4338ca; width: 48px; height: 48px;">
                    <i class="fas fa-address-book fa-lg"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-1" style="color: var(--text-heading);">Master Jenis Referensi Kerja</h4>
                    <p class="text-muted small mb-0">Kelola pilihan jenis referensi yang wajib dipilih pelamar pada kuesioner lamaran.</p>
                </div>
            </div>
            <a href="{{ route('admin.reference-types.create') }}" class="btn btn-primary px-4 fw-bold shadow-sm" style="border-radius: 20px;">
                <i class="fas fa-plus me-1"></i> Tambah Jenis Referensi
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-modern mb-0">
                <thead>
                    <tr>
                        <th width="80" class="text-center">ID</th>
                        <th>Jenis Referensi</th>
                        <th>Slug</th>
                        <th class="text-center">Digunakan</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($referenceTypes as $type)
                    <tr>
                        <td class="text-muted text-center fw-bold">#{{ $type->id }}</td>
                        <td>
                            <span class="fw-bold d-block text-dark" style="font-size: 1rem;">{{ $type->name }}</span>
                            @if($type->description)
                                <small class="text-muted">{{ Str::limit($type->description, 80) }}</small>
                            @endif
                        </td>
                        <td>
                            <code class="small bg-light px-2 py-1 rounded text-muted border">{{ $type->slug }}</code>
                        </td>
                        <td class="text-center">
                            <span class="count-indicator">{{ $type->references_count ?? 0 }}</span>
                        </td>
                        <td>
                            @if($type->is_active)
                                <span class="badge-soft badge-soft-success">
                                    <i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i> Aktif
                                </span>
                            @else
                                <span class="badge-soft badge-soft-secondary">
                                    <i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i> Nonaktif
                                </span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.reference-types.edit', $type) }}"
                               class="btn btn-action btn-light border text-warning me-1"
                               title="Edit Jenis Referensi">
                                <i class="fas fa-edit"></i>
                            </a>

                            <form action="{{ route('admin.reference-types.destroy', $type) }}"
                                  method="POST"
                                  class="d-inline"
                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus jenis referensi ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-action btn-light border text-danger" title="Hapus Jenis Referensi">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <div class="d-flex flex-column align-items-center">
                                <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                                    <i class="fas fa-address-book fa-2x text-muted opacity-50"></i>
                                </div>
                                <h6 class="fw-bold text-dark">Belum ada jenis referensi</h6>
                                <p class="text-muted small">Tambahkan master jenis referensi kerja seperti "Atasan Sebelumnya".</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($referenceTypes->hasPages())
        <div class="card-footer bg-white border-top py-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <small class="text-muted mb-0">
                Menampilkan {{ $referenceTypes->firstItem() }}-{{ $referenceTypes->lastItem() }} dari {{ $referenceTypes->total() }} jenis referensi
            </small>
            {{ $referenceTypes->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </div>
</div>
@endsection

