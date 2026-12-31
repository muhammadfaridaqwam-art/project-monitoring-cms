<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Project - PROJECT MONITORING CMS</title>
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
            <span class="user-avatar">{{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}</span>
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

    <main class="edit-page-shell">
        <div class="edit-page-top">
            <a href="{{ route('projects.index', request()->only(['search', 'status', 'per_page', 'page'])) }}" class="edit-back-link">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke daftar project
            </a>
            <span class="result-count"><i class="fa-regular fa-pen-to-square"></i> Project #{{ $project->id }}</span>
        </div>

        <section class="edit-card">
            <div class="edit-card-header">
                <p class="page-kicker">Project registry / Edit</p>
                <h1>Edit project</h1>
                <p>Perbarui informasi tim, status, dan detail project ini.</p>
            </div>
            <div class="edit-card-body">
                @if($errors->any())
                    <div class="alert alert-danger mb-3" role="alert">
                        Periksa kembali {{ $errors->count() }} field yang belum valid.
                    </div>
                @endif
                <form action="{{ route('projects.update', ['project' => $project->id] + request()->only(['search', 'status', 'per_page', 'page'])) }}" method="POST" class="edit-form">
                    @csrf
                    @method('PUT')
                    <div class="edit-form-grid">
                        <div class="span-2">
                            <label class="form-label">Nama project <span class="required-mark" aria-label="Wajib">*</span></label>
                            <input type="text" name="nama_project" class="form-control" value="{{ old('nama_project', $project->nama_project) }}" placeholder="Nama project" required>
                        </div>
                        <div>
                            <label class="form-label">Nama tim awal <span class="required-mark" aria-label="Wajib">*</span></label>
                            <input type="text" name="nama_tim_awal" class="form-control" value="{{ old('nama_tim_awal', $project->nama_tim_awal) }}" placeholder="Nama tim atau PIC" required>
                        </div>
                        <div>
                            <label class="form-label">Kontak tim awal</label>
                            <input type="text" name="kontak_tim_awal" class="form-control" value="{{ old('kontak_tim_awal', $project->kontak_tim_awal) }}" placeholder="Nomor WhatsApp PIC">
                        </div>
                        <div>
                            <label class="form-label">Nama tim lanjutan</label>
                            <input type="text" name="nama_tim_lanjutan" class="form-control" value="{{ old('nama_tim_lanjutan', $project->nama_tim_lanjutan) }}" placeholder="Kosongkan jika belum ada">
                        </div>
                        <div>
                            <label class="form-label">Kontak tim lanjutan</label>
                            <input type="text" name="kontak_tim_lanjutan" class="form-control" value="{{ old('kontak_tim_lanjutan', $project->kontak_tim_lanjutan) }}" placeholder="Nomor WhatsApp PIC lanjutan">
                        </div>
                        <div>
                            @php
                                $statusLower = strtolower($project->status);
                                $isCompleted = $statusLower === 'selesai' || str_starts_with($statusLower, 'sudah selesai');
                            @endphp
                            <label class="form-label">Status project <span class="required-mark" aria-label="Wajib">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="" disabled>Pilih status proyek</option>
                                <option value="On progres" @selected(old('status', str_starts_with($statusLower, 'on progres') ? 'On progres' : null) === 'On progres')>On progres</option>
                                <option value="Selesai" @selected(old('status', $isCompleted ? 'Selesai' : null) === 'Selesai')>Selesai</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Google Drive link</label>
                            <input type="url" name="gdrive_link" class="form-control" value="{{ old('gdrive_link', $project->gdrive_link) }}" placeholder="https://drive.google.com/...">
                        </div>
                        <div>
                            <label class="form-label">GitHub link</label>
                            <input type="url" name="github_link" class="form-control" value="{{ old('github_link', $project->github_link) }}" placeholder="https://github.com/...">
                        </div>
                        <div class="span-2">
                            <label class="form-label">Detail status</label>
                            <textarea name="status_detail" class="form-control" rows="3" maxlength="2000">{{ old('status_detail', $project->status_detail) }}</textarea>
                        </div>
                    </div>
                    <div class="edit-form-actions">
                        <a href="{{ route('projects.index', request()->only(['search', 'status', 'per_page', 'page'])) }}" class="btn-reset"><i class="fa-solid fa-arrow-left"></i> Batal</a>
                        <button type="submit" class="btn-save-project"><i class="fa-solid fa-check me-1"></i> Simpan perubahan</button>
                    </div>
                </form>

                <div class="delete-project-area">
                    <p>Penghapusan project tidak dapat dibatalkan.</p>
                    <form action="{{ route('projects.destroy', ['project' => $project->id] + request()->only(['search', 'status', 'per_page', 'page'])) }}" method="POST" class="delete-project-form">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn-delete-cms" data-confirm-delete data-project-name="{{ $project->nama_project }}"><i class="fa-regular fa-trash-can"></i> Hapus project</button>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <div class="modal fade" id="modalHapusProject" tabindex="-1" aria-labelledby="modalHapusProjectTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content confirm-modal">
                <div class="confirm-modal-icon" aria-hidden="true"><i class="fa-solid fa-trash-can"></i></div>
                <h2 id="modalHapusProjectTitle">Hapus project?</h2>
                <p><strong class="delete-project-name"></strong> akan dihapus dari daftar project. Tindakan ini tidak dapat dibatalkan.</p>
                <div class="confirm-modal-actions">
                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn-modal-danger" id="confirmDeleteProject">Hapus project</button>
                </div>
            </div>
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

        document.querySelector('.edit-form')?.addEventListener('submit', (event) => {
            const submitButton = event.currentTarget.querySelector('[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = '<span class="button-spinner" aria-hidden="true"></span> Menyimpan...';
            }
        });
    </script>
</body>
</html>
