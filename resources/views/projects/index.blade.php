<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PROJECT MONITORING CMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600&family=DM+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/project-monitoring.css') }}">
</head>
<body>

    <header class="top-navbar">
        <a href="{{ route('projects.index') }}" class="brand" aria-label="Project Monitoring Control Center">
            <span class="brand-mark" aria-hidden="true"><i class="fa-solid fa-layer-group"></i></span>
            <span class="brand-copy">
                <strong>PROJECT MONITORING</strong>
                <small>CONTROL CENTER</small>
            </span>
        </a>
        <div class="user-area">
            <span class="user-avatar" aria-hidden="true">{{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}</span>
            <div class="user-info">
                <span class="user-label">Signed in as</span>
                <strong>{{ Auth::user()->name ?? 'admin' }}</strong>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn-logout" aria-label="Logout"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Logout</button>
            </form>
        </div>
    </header>

    <main class="cms-container" id="main-content">
        <section class="page-intro">
            <div>
                <h1>Project monitoring</h1>
                <p class="page-description">Pantau progres, tim, dan detail setiap project dalam satu tempat.</p>
            </div>
            <button type="button" class="btn-add-project" data-bs-toggle="modal" data-bs-target="#modalTambahProject">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah project
            </button>
        </section>

        <div class="cms-card-body">
            @if(session('success'))
                <div class="toast-notification" role="status" aria-live="polite">
                    <span class="toast-icon"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                    <span>{{ session('success') }}</span>
                    <button type="button" class="toast-close" aria-label="Tutup notifikasi">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
            @endif
            @if(session('export_error'))
                <div class="toast-notification toast-notification-error" role="alert" aria-live="assertive">
                    <span class="toast-icon"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i></span>
                    <span>{{ session('export_error') }}</span>
                    <button type="button" class="toast-close" aria-label="Tutup notifikasi">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
            @endif

            <section class="projects-panel">
                <div class="panel-heading">
                    <div>
                        <p class="section-kicker">Project register</p>
                        <h2>Daftar project</h2>
                    </div>
                    <div class="panel-actions">
                        <span class="result-count" role="status" aria-live="polite" aria-atomic="true">
                            <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                            {{ $projects->count() }} ditampilkan dari {{ $projects->total() }}
                        </span>
                        <a
                            href="{{ route('projects.export.excel', request()->only(['search', 'status'])) }}"
                            class="btn-export btn-export-excel"
                            data-export-format="Excel"
                        >
                            <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
                            Export Excel
                        </a>
                        <a
                            href="{{ route('projects.export.pdf', request()->only(['search', 'status'])) }}"
                            class="btn-export btn-export-pdf"
                            data-export-format="PDF"
                        >
                            <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                            Export PDF
                        </a>
                    </div>
                </div>

                <div class="project-summary-cards" aria-label="Ringkasan statistik project">
                    <article class="summary-card summary-card-total">
                        <span class="summary-card-label">TOTAL PROJECT</span>
                        <strong class="summary-card-value">{{ $summary['total'] }}</strong>
                    </article>
                    <article class="summary-card summary-card-completed">
                        <span class="summary-card-label">PROJECT SELESAI</span>
                        <strong class="summary-card-value">{{ $summary['completed'] }}</strong>
                    </article>
                    <article class="summary-card summary-card-progress">
                        <span class="summary-card-label">ON PROGRESS</span>
                        <strong class="summary-card-value">{{ $summary['in_progress'] }}</strong>
                    </article>
                    <article class="summary-card summary-card-pending">
                        <span class="summary-card-label">BELUM DIMULAI</span>
                        <strong class="summary-card-value">{{ $summary['pending'] }}</strong>
                    </article>
                </div>

                <div class="filter-panel">
                    <div class="filter-caption">
                        <strong>Filter &amp; pencarian</strong>
                        <span>Temukan project lebih cepat</span>
                    </div>
                <form action="{{ route('projects.index') }}" method="GET" class="project-filters" aria-label="Pencarian dan filter project">
                    <label class="search-control">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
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
                    <label class="page-size-control">
                        <span class="visually-hidden">Jumlah project per halaman</span>
                        <select name="per_page" class="form-select" aria-label="Jumlah project per halaman">
                            @foreach([10, 25, 50] as $pageSize)
                                <option value="{{ $pageSize }}" @selected((int) request('per_page', 10) === $pageSize)>{{ $pageSize }} per halaman</option>
                            @endforeach
                        </select>
                    </label>
                    <noscript>
                        <button type="submit" class="btn-search"><i class="fa-solid fa-sliders" aria-hidden="true"></i> Terapkan</button>
                    </noscript>
                    @if(request('search') || request('status') || (int) request('per_page', 10) !== 10)
                        <a href="{{ route('projects.index') }}" class="btn-reset"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Reset</a>
                    @endif
                </form>
                </div>

            <div class="loading-state" role="status" aria-live="polite">
                <span class="loading-spinner" aria-hidden="true"></span>
                Memuat daftar project...
            </div>
            <div class="project-results">
            <div class="table-responsive">
                <table class="table-cms" aria-label="Daftar project">
                    <thead>
                        <tr>
                            <th scope="col" class="column-number">No</th>
                            <th scope="col">Nama project</th>
                            <th scope="col">Tim awal</th>
                            <th scope="col" class="column-secondary">Kontak awal</th>
                            <th scope="col" class="column-secondary">Tim lanjutan</th>
                            <th scope="col" class="column-secondary">Kontak lanjutan</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="column-secondary">Detail status</th>
                            <th scope="col" class="column-secondary">Drive/GitHub</th>
                            <th scope="col">Aksi</th>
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
                                <td class="column-number" data-label="No">{{ str_pad($projects->firstItem() + $index, 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="project-name-cell" data-label="Nama project">{{ $project->nama_project }}</td>
                                <td data-label="Tim awal">{{ $project->nama_tim_awal }}</td>
                                <td class="column-secondary wa-contact-cell" data-label="Kontak awal">
                                    @if($waAwal)
                                        <a href="{{ $waAwal }}" target="_blank" rel="noopener noreferrer" class="wa-link" title="Hubungi melalui WhatsApp" aria-label="Hubungi melalui WhatsApp">
                                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                        </a>
                                    @else
                                        <span class="muted-dash">-</span>
                                    @endif
                                </td>
                                <td class="column-secondary" data-label="Tim lanjutan">{{ $project->nama_tim_lanjutan ?: '-' }}</td>
                                <td class="column-secondary wa-contact-cell" data-label="Kontak lanjutan">
                                    @if($waLanjutan)
                                        <a href="{{ $waLanjutan }}" target="_blank" rel="noopener noreferrer" class="wa-link" title="Hubungi melalui WhatsApp" aria-label="Hubungi melalui WhatsApp">
                                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                        </a>
                                    @else
                                        <span class="muted-dash">-</span>
                                    @endif
                                </td>
                                <td data-label="Status">
                                    @if($isCompleted)
                                        <span class="status-pill status-completed">Selesai</span>
                                    @elseif(str_starts_with($statusLower, 'on progres'))
                                        <span class="status-pill status-progress">On progres</span>
                                    @else
                                        {{ $project->status }}
                                    @endif
                                </td>
                                <td class="column-secondary status-detail-cell" data-label="Detail status">{{ $project->status_detail ?: '-' }}</td>
                                <td class="column-secondary project-link-cell" data-label="Drive">
                                    <div class="project-link-actions">
                                        @if($project->gdrive_link)
                                            <a href="{{ $project->gdrive_link }}" target="_blank" rel="noopener noreferrer" class="btn-gdrive" title="Buka Google Drive" aria-label="Buka Google Drive">
                                                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                                <span>Drive</span>
                                            </a>
                                        @else
                                            <span class="btn-gdrive link-button-disabled" aria-disabled="true" title="Google Drive belum ditambahkan">
                                                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                                <span>Drive</span>
                                            </span>
                                        @endif
                                        @if($project->github_link)
                                            <a href="{{ $project->github_link }}" target="_blank" rel="noopener noreferrer" class="btn-gdrive" title="Buka GitHub" aria-label="Buka GitHub">
                                                <i class="fa-brands fa-github" aria-hidden="true"></i>
                                                <span>GitHub</span>
                                            </a>
                                        @else
                                            <span class="btn-gdrive link-button-disabled" aria-disabled="true" title="GitHub belum ditambahkan">
                                                <i class="fa-brands fa-github" aria-hidden="true"></i>
                                                <span>GitHub</span>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="actions-cell" data-label="Aksi">
                                    <div class="row-actions">
                                        <a href="{{ route('projects.edit', ['project' => $project->id] + request()->only(['search', 'status', 'per_page', 'page'])) }}" class="btn-edit-cms" title="Edit project" aria-label="Edit {{ $project->nama_project }}">
                                            <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                                            Edit
                                        </a>
                                        <form action="{{ route('projects.destroy', ['project' => $project->id] + request()->only(['search', 'status', 'per_page', 'page'])) }}" method="POST" class="delete-project-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn-delete-cms" data-confirm-delete title="Hapus project" data-project-name="{{ $project->nama_project }}" aria-label="Hapus {{ $project->nama_project }}">
                                                <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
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
                                        <span class="empty-state-icon" aria-hidden="true"><i class="fa-regular fa-folder-open"></i></span>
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
            <div class="pagination-footer">
                <p class="pagination-summary">
                    Menampilkan {{ $projects->firstItem() ?? 0 }}–{{ $projects->lastItem() ?? 0 }} dari {{ $projects->total() }} project
                </p>
                    <nav class="pagination-nav" aria-label="Navigasi halaman project">
                        <span class="pagination-mobile-summary">Halaman {{ $projects->currentPage() }} dari {{ $projects->lastPage() }}</span>
                        <div class="pagination-links">
                            @if($projects->onFirstPage())
                                <button type="button" class="pagination-control is-disabled" disabled>Sebelumnya</button>
                            @else
                                <a class="pagination-control" href="{{ $projects->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                            @endif
                            @if($projects->lastPage() === 1)
                                <span class="pagination-page is-current" aria-current="page">1</span>
                            @endif
                            @foreach($projects->linkCollection()->slice(1, -1) as $pageLink)
                                @if($pageLink['url'] === null)
                                    <span class="pagination-ellipsis" aria-hidden="true">…</span>
                                @elseif($pageLink['active'])
                                    <span class="pagination-page is-current" aria-current="page">{{ $pageLink['label'] }}</span>
                                @else
                                    <a class="pagination-page" href="{{ $pageLink['url'] }}" aria-label="Halaman {{ $pageLink['label'] }}">{{ $pageLink['label'] }}</a>
                                @endif
                            @endforeach
                            @if($projects->hasMorePages())
                                <a class="pagination-control" href="{{ $projects->nextPageUrl() }}" rel="next">Berikutnya</a>
                            @else
                                <button type="button" class="pagination-control is-disabled" disabled>Berikutnya</button>
                            @endif
                        </div>
                    </nav>
            </div>
            </div>
            </section>
        </div>
    </main>

    <div class="modal fade" id="modalHapusProject" tabindex="-1" aria-labelledby="modalHapusProjectTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content confirm-modal">
                <div class="confirm-modal-icon" aria-hidden="true">
                    <i class="fa-solid fa-trash-can"></i>
                </div>
                <h2 id="modalHapusProjectTitle">Hapus project?</h2>
                <p><strong class="delete-project-name"></strong> akan dihapus dari daftar project. Tindakan ini tidak dapat dibatalkan.</p>
                <div class="confirm-modal-actions">
                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn-modal-danger" id="confirmDeleteProject">Hapus project</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTambahProject" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form action="{{ route('projects.store') }}" method="POST" class="modal-content add-project-modal">
                @csrf
                <div class="modal-header">
                    <div class="modal-title-wrap">
                        <span class="modal-title-icon" aria-hidden="true"><i class="fa-solid fa-folder-plus"></i></span>
                        <div>
                            <h5 class="modal-title">Tambah project baru</h5>
                            <p class="modal-title-caption">Lengkapi informasi project yang akan dipantau.</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    @if($errors->any())
                        <div class="alert alert-danger mb-3" role="alert">
                            Periksa kembali field yang belum valid.
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label">Nama project <span class="required-mark" aria-label="Wajib">*</span></label>
                        <input type="text" name="nama_project" class="form-control" value="{{ old('nama_project') }}" placeholder="Contoh: Implementasi dashboard" required>
                    </div>
                    <fieldset class="form-fieldset">
                        <legend>Informasi tim</legend>
                    <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama tim awal <span class="required-mark" aria-label="Wajib">*</span></label>
                        <input type="text" name="nama_tim_awal" class="form-control" value="{{ old('nama_tim_awal') }}" placeholder="Nama tim atau PIC" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kontak tim awal (WhatsApp)</label>
                        <input type="text" name="kontak_tim_awal" class="form-control" value="{{ old('kontak_tim_awal') }}" placeholder="wa.me/+628... atau 08...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nama tim lanjutan</label>
                        <input type="text" name="nama_tim_lanjutan" class="form-control" value="{{ old('nama_tim_lanjutan') }}" placeholder="Kosongkan jika belum ada">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kontak tim lanjutan (WhatsApp)</label>
                        <input type="text" name="kontak_tim_lanjutan" class="form-control" value="{{ old('kontak_tim_lanjutan') }}" placeholder="Nomor WhatsApp PIC lanjutan">
                    </div>
                    </div>
                    </fieldset>
                    <fieldset class="form-fieldset">
                        <legend>Status dan dokumentasi</legend>
                    <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Status project <span class="required-mark" aria-label="Wajib">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="" selected disabled>Pilih status proyek</option>
                            <option value="On progres" @selected(old('status') === 'On progres')>On progres</option>
                            <option value="Selesai" @selected(old('status') === 'Selesai')>Selesai</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Link Google Drive</label>
                        <input type="url" name="gdrive_link" class="form-control" value="{{ old('gdrive_link') }}" placeholder="https://drive.google.com/...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Link GitHub</label>
                        <input type="url" name="github_link" class="form-control" value="{{ old('github_link') }}" placeholder="https://github.com/...">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Detail status</label>
                        <textarea name="status_detail" class="form-control" rows="3" maxlength="2000" placeholder="Ringkasan progres, kendala, atau catatan berikutnya">{{ old('status_detail') }}</textarea>
                    </div>
                    </div>
                    </fieldset>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-save-project"><i class="fa-solid fa-check me-1" aria-hidden="true"></i> Simpan project</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        if (!window.bootstrap) {
            const modalInstances = new WeakMap();
            const fallbackModal = {
                getOrCreateInstance(element) {
                    if (!element) {
                        return null;
                    }
                    if (!modalInstances.has(element)) {
                        modalInstances.set(element, {
                            show() {
                                if (element.classList.contains('show')) {
                                    return;
                                }
                                element.style.display = 'block';
                                element.classList.add('show');
                                element.removeAttribute('aria-hidden');
                                element.setAttribute('aria-modal', 'true');
                                document.body.classList.add('modal-open');
                                const backdrop = document.createElement('div');
                                backdrop.className = 'modal-backdrop';
                                document.body.appendChild(backdrop);
                                element.querySelector('button, input, select, textarea, a[href]')?.focus();
                            },
                            hide() {
                                element.style.display = '';
                                element.classList.remove('show');
                                element.setAttribute('aria-hidden', 'true');
                                element.removeAttribute('aria-modal');
                                document.body.classList.remove('modal-open');
                                document.querySelector('.modal-backdrop')?.remove();
                            },
                        });
                    }
                    return modalInstances.get(element);
                },
            };
            window.bootstrap = { Modal: fallbackModal };
        }
    </script>
    <script>
        let deleteForm = null;
        const deleteModalElement = document.querySelector('#modalHapusProject');
        const deleteModal = deleteModalElement ? bootstrap.Modal.getOrCreateInstance(deleteModalElement) : null;
        const showModalElement = (modal) => {
            if (!modal) {
                return;
            }
            modal.style.display = 'block';
            modal.classList.add('show');
            modal.removeAttribute('aria-hidden');
            modal.setAttribute('aria-modal', 'true');
            document.body.classList.add('modal-open');
            if (!document.querySelector('.modal-backdrop')) {
                const backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop';
                document.body.appendChild(backdrop);
            }
        };

        document.querySelectorAll('[data-bs-toggle="modal"]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                const target = document.querySelector(trigger.dataset.bsTarget);
                bootstrap.Modal.getOrCreateInstance(target)?.show();
            });
        });

        document.querySelectorAll('[data-bs-dismiss="modal"]').forEach((button) => {
            button.addEventListener('click', () => {
                const modal = button.closest('.modal');
                modal?.classList.remove('show');
                if (modal) {
                    modal.style.display = '';
                    modal.setAttribute('aria-hidden', 'true');
                    modal.removeAttribute('aria-modal');
                }
                document.body.classList.remove('modal-open');
                document.querySelector('.modal-backdrop')?.remove();
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                document.querySelector('.modal.show')?.dispatchEvent(new Event('hide.bs.modal'));
                document.querySelectorAll('.modal.show').forEach((modal) => {
                    modal.classList.remove('show');
                    modal.style.display = '';
                    modal.setAttribute('aria-hidden', 'true');
                    modal.removeAttribute('aria-modal');
                });
                document.body.classList.remove('modal-open');
                document.querySelector('.modal-backdrop')?.remove();
            }
        });

        document.querySelectorAll('[data-confirm-delete]').forEach((button) => {
            button.addEventListener('click', () => {
                deleteForm = button.closest('.delete-project-form');
                const name = button.dataset.projectName;
                const nameElement = deleteModalElement?.querySelector('.delete-project-name');
                if (nameElement) {
                    nameElement.textContent = name;
                }
                showModalElement(deleteModalElement);
            });
        });

        document.querySelector('#confirmDeleteProject')?.addEventListener('click', (event) => {
            if (!deleteForm) {
                return;
            }
            event.currentTarget.disabled = true;
            event.currentTarget.innerHTML = '<span class="button-spinner" aria-hidden="true"></span> Menghapus...';
            deleteForm.submit();
        });

        document.querySelector('.toast-close')?.addEventListener('click', (event) => {
            event.currentTarget.closest('.toast-notification')?.remove();
        });

        document.querySelectorAll('[data-export-format]').forEach((button) => {
            button.addEventListener('click', (event) => {
                if (button.classList.contains('is-loading')) {
                    event.preventDefault();
                    return;
                }

                button.classList.add('is-loading');
                button.setAttribute('aria-busy', 'true');
                const originalContent = button.innerHTML;
                button.innerHTML = '<span class="button-spinner" aria-hidden="true"></span> Menyiapkan ' + button.dataset.exportFormat;

                window.setTimeout(() => {
                    button.classList.remove('is-loading');
                    button.removeAttribute('aria-busy');
                    button.innerHTML = originalContent;
                }, 2500);
            });
        });

        document.querySelectorAll('#modalTambahProject form, .edit-form').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const submitButton = form.querySelector('[type="submit"]');
                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.innerHTML = '<span class="button-spinner" aria-hidden="true"></span> Menyimpan...';
                }
            });
        });

        @if($errors->any())
            bootstrap.Modal.getOrCreateInstance(document.querySelector('#modalTambahProject')).show();
        @endif

        const projectFilters = document.querySelector('.project-filters');

        if (projectFilters) {
            const searchInput = projectFilters.querySelector('input[name="search"]');
            const statusFilter = projectFilters.querySelector('select[name="status"]');
            const pageSize = projectFilters.querySelector('select[name="per_page"]');
            const projectsPanel = document.querySelector('.projects-panel');
            let searchTimeout;
            let activeRequest;

            async function refreshProjects() {
                const url = new URL(projectFilters.action, window.location.href);
                const formData = new FormData(projectFilters);

                for (const [name, value] of formData.entries()) {
                    if (value) {
                        url.searchParams.set(name, value);
                    } else {
                        url.searchParams.delete(name);
                    }
                }
                url.searchParams.delete('page');

                if (activeRequest) {
                    activeRequest.abort();
                }

                const request = new AbortController();
                activeRequest = request;
                projectsPanel.setAttribute('aria-busy', 'true');

                try {
                    const response = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        signal: request.signal
                    });

                    if (!response.ok) {
                        throw new Error(`Filter request failed with status ${response.status}`);
                    }

                    const responseDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
                    const updatedCount = responseDocument.querySelector('.result-count');
                    const updatedResults = responseDocument.querySelector('.project-results');
                    const currentCount = projectsPanel.querySelector('.result-count');
                    const currentResults = projectsPanel.querySelector('.project-results');

                    if (!updatedCount || !updatedResults || !currentCount || !currentResults) {
                        throw new Error('Filter response did not contain the expected project results.');
                    }

                    currentCount.replaceWith(document.importNode(updatedCount, true));
                    currentResults.replaceWith(document.importNode(updatedResults, true));

                    const currentReset = projectFilters.querySelector('.btn-reset');
                    const updatedReset = responseDocument.querySelector('.project-filters .btn-reset');

                    if (updatedReset && currentReset) {
                        currentReset.href = updatedReset.href;
                    } else if (updatedReset) {
                        projectFilters.append(document.importNode(updatedReset, true));
                    } else if (currentReset) {
                        currentReset.remove();
                    }

                    window.history.replaceState(null, '', url);
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        console.error('Unable to refresh project filters:', error);
                        window.alert('Filter project gagal dimuat. Periksa koneksi lalu coba lagi.');
                    }
                } finally {
                    if (activeRequest === request) {
                        activeRequest = null;
                        projectsPanel.removeAttribute('aria-busy');
                    }
                }
            }

            projectFilters.addEventListener('submit', (event) => {
                event.preventDefault();
                window.clearTimeout(searchTimeout);
                refreshProjects();
            });
            searchInput.addEventListener('input', () => {
                window.clearTimeout(searchTimeout);
                searchTimeout = window.setTimeout(() => projectFilters.requestSubmit(), 250);
            });
            statusFilter.addEventListener('change', () => {
                window.clearTimeout(searchTimeout);
                projectFilters.requestSubmit();
            });
            pageSize.addEventListener('change', () => {
                window.clearTimeout(searchTimeout);
                projectFilters.requestSubmit();
            });
        }
    </script>
</body>
</html>