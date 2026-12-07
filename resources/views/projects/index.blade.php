<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PROJECT MONITORING CMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            background-color: #f4f5f7;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            color: #212529;
        }
        .top-navbar {
            background-color: #f9571e;
            color: #ffffff;
            padding: 16px 42px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .top-navbar .brand {
            font-size: 18px;
            font-weight: 500;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .top-navbar .user-area {
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 15px;
        }
        .btn-logout {
            background-color: #ffffff;
            color: #333333;
            border: none;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
        }
        .btn-logout:hover {
            background-color: #e9ecef;
        }
        .cms-container {
            max-width: 1120px;
            margin: 56px auto;
            background-color: #ffffff;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
            border-radius: 2px;
            overflow: hidden;
        }
        .cms-card-header {
            background-color: #f9571e;
            color: #ffffff;
            text-align: center;
            padding: 18px 20px;
            font-size: 24px;
            font-weight: 500;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .cms-card-body {
            padding: 28px 24px 36px 24px;
        }
        .table-cms {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        .table-cms thead th {
            background-color: #2c3338;
            color: #ffffff;
            font-weight: 600;
            text-align: center;
            vertical-align: middle;
            padding: 14px 10px;
            line-height: 1.35;
        }
        .table-cms tbody tr:nth-child(odd) {
            background-color: #ededed;
        }
        .table-cms tbody tr:nth-child(even) {
            background-color: #ffffff;
        }
        .table-cms tbody td {
            padding: 16px 10px;
            text-align: center;
            vertical-align: middle;
            color: #222222;
        }
        .table-cms tbody td.text-left-col {
            text-align: left;
            padding-left: 14px;
        }
        .wa-link {
            color: #f9571e;
            text-decoration: underline;
            word-break: break-word;
            display: inline-block;
            max-width: 105px;
            line-height: 1.4;
        }
        .wa-link:hover {
            color: #d1400c;
        }
        .btn-gdrive {
            background-color: #17a2b8;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 8px 14px;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 13px;
            line-height: 1.25;
            min-width: 76px;
        }
        .btn-gdrive:hover {
            background-color: #138496;
            color: #ffffff;
        }
        .btn-gdrive i {
            font-size: 13px;
            margin-bottom: 4px;
        }
        .btn-edit-cms {
            background-color: #f9571e;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 8px 14px;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 13px;
            line-height: 1.25;
            min-width: 58px;
        }
        .btn-edit-cms:hover {
            background-color: #e04812;
            color: #ffffff;
        }
        .btn-edit-cms i {
            font-size: 13px;
            margin-bottom: 4px;
        }
        .btn-delete-cms {
            background-color: #dc3545;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 8px 14px;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            line-height: 1.25;
            min-width: 58px;
        }
        .btn-delete-cms:hover {
            background-color: #bb2d3b;
            color: #ffffff;
        }
        .btn-delete-cms i {
            font-size: 13px;
            margin-bottom: 4px;
        }
        .toolbar-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }
        .project-filters {
            display: flex;
            flex: 1;
            gap: 8px;
            flex-wrap: wrap;
        }
        .project-filters .form-control {
            flex: 1 1 220px;
            max-width: 360px;
        }
        .project-filters .form-select {
            flex: 0 1 190px;
        }
        .btn-add-project {
            background-color: #2c3338;
            color: #fff;
            border: none;
            padding: 6px 14px;
            border-radius: 4px;
            font-size: 13px;
        }
        .btn-add-project:hover {
            background-color: #1f2428;
            color: #fff;
        }
    </style>
</head>
<body>

    <header class="top-navbar">
        <div class="brand">PROJECT MONITORING CMS</div>
        <div class="user-area">
            <span>Welcome, {{ Auth::user()->name ?? 'admin' }}</span>
            <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </header>

    <main class="cms-container">
        <div class="cms-card-header">
            PROJECT MONITORING CMS
        </div>

        <div class="cms-card-body">
            @if(session('success'))
                <div class="alert alert-success py-2 px-3 mb-3" style="font-size: 14px;">
                    {{ session('success') }}
                </div>
            @endif

            <div class="toolbar-top">
                <form action="{{ route('projects.index') }}" method="GET" class="project-filters">
                    <input
                        type="search"
                        name="search"
                        class="form-control"
                        placeholder="Cari nama project atau tim..."
                        value="{{ request('search') }}"
                        aria-label="Cari nama project, tim awal, atau tim lanjutan"
                    >
                    <select name="status" class="form-select" aria-label="Filter status">
                        <option value="">Semua status</option>
                        <option value="in_progress" @selected(request('status') === 'in_progress')>On progres</option>
                        <option value="completed" @selected(request('status') === 'completed')>Sudah selesai (termasuk potensi dikembangkan)</option>
                    </select>
                    <button type="submit" class="btn btn-dark">Cari</button>
                    @if(request('search') || request('status'))
                        <a href="{{ route('projects.index') }}" class="btn btn-outline-secondary">Reset</a>
                    @endif
                </form>
                <button type="button" class="btn-add-project" data-bs-toggle="modal" data-bs-target="#modalTambahProject">
                    <i class="fa-solid fa-plus me-1"></i> Tambah Project
                </button>
            </div>

            <div class="table-responsive">
                <table class="table-cms">
                    <thead>
                        <tr>
                            <th style="width: 4%;">No</th>
                            <th style="width: 12%;">Nama Project</th>
                            <th style="width: 9%;">Nama Tim<br>Awal</th>
                            <th style="width: 11%;">Kontak<br>Tim<br>Awal</th>
                            <th style="width: 9%;">Nama<br>Tim<br>Lanjutan</th>
                            <th style="width: 11%;">Kontak<br>Tim<br>Lanjutan</th>
                            <th style="width: 8%;">Status Proyek</th>
                            <th style="width: 18%;">Detail Status</th>
                            <th style="width: 8%;">Google<br>Drive Link</th>
                            <th style="width: 10%;">Aksi</th>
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
                                <td>{{ $index + 1 }}</td>
                                <td class="text-left-col">{{ $project->nama_project }}</td>
                                <td>{{ $project->nama_tim_awal }}</td>
                                <td>
                                    @if($waAwal)
                                        <a href="{{ $waAwal }}" target="_blank" class="wa-link">
                                            {{ $project->kontak_tim_awal }}
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $project->nama_tim_lanjutan ?: '-' }}</td>
                                <td>
                                    @if($waLanjutan)
                                        <a href="{{ $waLanjutan }}" target="_blank" class="wa-link">
                                            {{ $project->kontak_tim_lanjutan }}
                                        </a>
                                    @else
                                        <span class="wa-link" style="text-decoration: underline;">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($isCompleted)
                                        <span class="badge bg-success">Selesai</span>
                                    @elseif(str_starts_with($statusLower, 'on progres'))
                                        <span class="badge bg-warning text-dark">On progres</span>
                                    @else
                                        {{ $project->status }}
                                    @endif
                                </td>
                                <td class="text-left-col">{{ $project->status_detail ?: '-' }}</td>
                                <td>
                                    <a href="{{ $project->gdrive_link ?? '#' }}" target="_blank" class="btn-gdrive">
                                        <i class="fa-solid fa-link"></i>
                                        <span>Lihat<br>Project</span>
                                    </a>
                                </td>
                                <td>
                                    <div class="d-flex flex-column align-items-center gap-2">
                                        <a href="{{ route('projects.edit', $project->id) }}" class="btn-edit-cms">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                            <span>Edit</span>
                                        </a>
                                        <form action="{{ route('projects.destroy', $project->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus project ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-delete-cms">
                                                <i class="fa-regular fa-trash-can"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-4 text-muted">
                                    @if(request('search') || request('status'))
                                        Tidak ada project yang sesuai dengan filter.
                                    @else
                                        Belum ada data project.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div class="modal fade" id="modalTambahProject" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('projects.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header" style="background-color:#f9571e; color:#fff;">
                    <h5 class="modal-title">Tambah Project Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Nama Project</label>
                        <input type="text" name="nama_project" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Nama Tim Awal</label>
                        <input type="text" name="nama_tim_awal" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Kontak Tim Awal (WA)</label>
                        <input type="text" name="kontak_tim_awal" class="form-control" placeholder="wa.me/+628... atau 08...">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Nama Tim Lanjutan</label>
                        <input type="text" name="nama_tim_lanjutan" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Kontak Tim Lanjutan (WA)</label>
                        <input type="text" name="kontak_tim_lanjutan" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Status Proyek</label>
                        <select name="status" class="form-select" required>
                            <option value="" selected disabled>Pilih status proyek</option>
                            <option value="On progres" @selected(old('status') === 'On progres')>On progres</option>
                            <option value="Selesai" @selected(old('status') === 'Selesai')>Selesai</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Detail Status</label>
                        <textarea name="status_detail" class="form-control" rows="2" maxlength="2000">{{ old('status_detail') }}</textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Google Drive Link</label>
                        <input type="url" name="gdrive_link" class="form-control" placeholder="https://drive.google.com/...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn text-white" style="background-color:#f9571e;">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>