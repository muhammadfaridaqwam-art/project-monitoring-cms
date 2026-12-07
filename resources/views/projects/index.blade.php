<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PROJECT MONITORING CMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/project-monitoring.css') }}">
</head>
<body>

    <header class="top-navbar">
        <a href="{{ route('projects.index') }}" class="brand">
            <span class="brand-mark"><i class="fa-solid fa-layer-group"></i></span>
            <span class="brand-copy">
                <strong>PROJECT MONITORING</strong>
                <small>CONTROL CENTER</small>
            </span>
        </a>
        <div class="user-area">
            <span class="user-avatar">{{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}</span>
            <div class="user-info">
                <span class="user-label">Signed in as</span>
                <strong>{{ Auth::user()->name ?? 'admin' }}</strong>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn-logout"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</button>
            </form>
        </div>
    </header>

    <main class="cms-container">
        <section class="page-intro">
            <div>
                <p class="page-kicker">Workspace / Project management</p>
                <h1>Project monitoring</h1>
                <p class="page-description">Pantau progres, tim, dan detail setiap project dalam satu tempat.</p>
            </div>
            <button type="button" class="btn-add-project" data-bs-toggle="modal" data-bs-target="#modalTambahProject">
                <i class="fa-solid fa-plus"></i> Tambah project
            </button>
        </section>

        <div class="cms-card-body">
            @if(session('success'))
                <div class="alert alert-success py-2 px-3 mb-3">
                    {{ session('success') }}
                </div>
            @endif

            <section class="projects-panel">
                <div class="panel-heading">
                    <div>
                        <p class="section-kicker">Project register</p>
                        <h2>Daftar project</h2>
                    </div>
                    <span class="result-count">
                        <i class="fa-solid fa-list-check"></i>
                        {{ $projects->count() }} ditampilkan
                    </span>
                </div>

                <div class="filter-panel">
                    <div class="filter-caption">
                        <strong>Filter &amp; pencarian</strong>
                        <span>Temukan project lebih cepat</span>
                    </div>
                <form action="{{ route('projects.index') }}" method="GET" class="project-filters">
                    <label class="search-control">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input
                            type="search"
                            name="search"
                            class="form-control"
                            placeholder="Cari nama project atau tim..."
                            value="{{ request('search') }}"
                            aria-label="Cari nama project, tim awal, atau tim lanjutan"
                        >
                    </label>
                    <label class="filter-select-control">
                    <select name="status" class="form-select" aria-label="Filter status proyek">
                        <option value="">Semua status</option>
                        <option value="in_progress" @selected(request('status') === 'in_progress')>On progres</option>
                        <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
                    </select>
                    </label>
                    <button type="submit" class="btn-search"><i class="fa-solid fa-sliders"></i> Terapkan</button>
                    @if(request('search') || request('status'))
                        <a href="{{ route('projects.index') }}" class="btn-reset"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                    @endif
                </form>
                </div>

            <div class="table-responsive">
                <table class="table-cms">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama project</th>
                            <th>Tim awal</th>
                            <th>Kontak awal</th>
                            <th>Tim lanjutan</th>
                            <th>Kontak lanjutan</th>
                            <th>Status</th>
                            <th>Detail status</th>
                            <th>Drive</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($projects as $index => $project)
                            @php
                                $waAwal = $project->formatWaUrl($project->kontak_tim_awal);
                                $waLanjutan = $project->formatWaUrl($project->kontak_tim_lanjutan);
                                $statusLower = strtolower($project->status);
                                $isCompleted = $statusLower === 'selesai' || str_starts_with($statusLower, 'sudah selesai');
                            @endphp
                            <tr>
                                <td>{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="project-name-cell">{{ $project->nama_project }}</td>
                                <td>{{ $project->nama_tim_awal }}</td>
                                <td>
                                    @if($waAwal)
                                        <a href="{{ $waAwal }}" target="_blank" class="wa-link">
                                            {{ $project->kontak_tim_awal }}
                                        </a>
                                    @else
                                        <span class="muted-dash">-</span>
                                    @endif
                                </td>
                                <td>{{ $project->nama_tim_lanjutan ?: '-' }}</td>
                                <td>
                                    @if($waLanjutan)
                                        <a href="{{ $waLanjutan }}" target="_blank" class="wa-link">
                                            {{ $project->kontak_tim_lanjutan }}
                                        </a>
                                    @else
                                        <span class="muted-dash">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($isCompleted)
                                        <span class="status-pill status-completed">Selesai</span>
                                    @elseif(str_starts_with($statusLower, 'on progres'))
                                        <span class="status-pill status-progress">On progres</span>
                                    @else
                                        {{ $project->status }}
                                    @endif
                                </td>
                                <td class="status-detail-cell">{{ $project->status_detail ?: '-' }}</td>
                                <td>
                                    <a href="{{ $project->gdrive_link ?? '#' }}" target="_blank" class="btn-gdrive">
                                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                        <span>Lihat</span>
                                    </a>
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <a href="{{ route('projects.edit', $project->id) }}" class="btn-edit-cms">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                            Edit
                                        </a>
                                        <form action="{{ route('projects.destroy', $project->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus project ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-delete-cms">
                                                <i class="fa-regular fa-trash-can"></i>
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10">
                                    <div class="empty-state">
                                        <span class="empty-state-icon"><i class="fa-regular fa-folder-open"></i></span>
                                        <strong>
                                            @if(request('search') || request('status'))
                                                Tidak ada project yang cocok
                                            @else
                                                Belum ada project
                                            @endif
                                        </strong>
                                        <span>
                                            @if(request('search') || request('status'))
                                                Coba ubah kata kunci atau reset filter untuk melihat semua project.
                                            @else
                                                Tambahkan project baru untuk mulai memantau progres.
                                            @endif
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            </section>
        </div>
    </main>

    <div class="modal fade" id="modalTambahProject" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form action="{{ route('projects.store') }}" method="POST" class="modal-content add-project-modal">
                @csrf
                <div class="modal-header">
                    <div class="modal-title-wrap">
                        <span class="modal-title-icon"><i class="fa-solid fa-folder-plus"></i></span>
                        <div>
                            <h5 class="modal-title">Tambah project baru</h5>
                            <p class="modal-title-caption">Lengkapi informasi project yang akan dipantau.</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Project</label>
                        <input type="text" name="nama_project" class="form-control" required>
                    </div>
                    <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama Tim Awal</label>
                        <input type="text" name="nama_tim_awal" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kontak Tim Awal (WA)</label>
                        <input type="text" name="kontak_tim_awal" class="form-control" placeholder="wa.me/+628... atau 08...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nama Tim Lanjutan</label>
                        <input type="text" name="nama_tim_lanjutan" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kontak Tim Lanjutan (WA)</label>
                        <input type="text" name="kontak_tim_lanjutan" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Status Proyek</label>
                        <select name="status" class="form-select" required>
                            <option value="" selected disabled>Pilih status proyek</option>
                            <option value="On progres" @selected(old('status') === 'On progres')>On progres</option>
                            <option value="Selesai" @selected(old('status') === 'Selesai')>Selesai</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Google Drive Link</label>
                        <input type="url" name="gdrive_link" class="form-control" placeholder="https://drive.google.com/...">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Detail Status</label>
                        <textarea name="status_detail" class="form-control" rows="2" maxlength="2000">{{ old('status_detail') }}</textarea>
                    </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-save-project"><i class="fa-solid fa-check me-1"></i> Simpan project</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>