<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Project - PROJECT MONITORING CMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background-color:#f4f5f7;">
    <div class="container mt-5" style="max-width: 650px;">
        <div class="card shadow-sm border-0">
            <div class="card-header text-white text-center py-3" style="background-color:#f9571e; font-size:20px; font-weight:500;">
                EDIT PROJECT
            </div>
            <div class="card-body p-4">
                <form action="{{ route('projects.update', $project->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Nama Project</label>
                        <input type="text" name="nama_project" class="form-control" value="{{ $project->nama_project }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Tim Awal</label>
                        <input type="text" name="nama_tim_awal" class="form-control" value="{{ $project->nama_tim_awal }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kontak Tim Awal</label>
                        <input type="text" name="kontak_tim_awal" class="form-control" value="{{ $project->kontak_tim_awal }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Tim Lanjutan</label>
                        <input type="text" name="nama_tim_lanjutan" class="form-control" value="{{ $project->nama_tim_lanjutan }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kontak Tim Lanjutan</label>
                        <input type="text" name="kontak_tim_lanjutan" class="form-control" value="{{ $project->kontak_tim_lanjutan }}">
                    </div>
                    <div class="mb-3">
                        @php
                            $statusLower = strtolower($project->status);
                            $isCompleted = $statusLower === 'selesai' || str_starts_with($statusLower, 'sudah selesai');
                        @endphp
                        <label class="form-label">Status Proyek</label>
                        <select name="status" class="form-select" required>
                            <option value="" disabled>Pilih status proyek</option>
                            <option value="On progres" @selected(str_starts_with($statusLower, 'on progres'))>On progres</option>
                            <option value="Selesai" @selected($isCompleted)>Selesai</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Detail Status</label>
                        <textarea name="status_detail" class="form-control" rows="3" maxlength="2000">{{ old('status_detail', $project->status_detail) }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Google Drive Link</label>
                        <input type="url" name="gdrive_link" class="form-control" value="{{ $project->gdrive_link }}">
                    </div>
                    <div class="d-flex justify-content-between">
                        <a href="{{ route('projects.index') }}" class="btn btn-secondary">Kembali</a>
                        <button type="submit" class="btn text-white" style="background-color:#f9571e;">Simpan Perubahan</button>
                    </div>
                </form>

                <hr class="my-4">
                <form action="{{ route('projects.destroy', $project->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus project ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm w-100">Hapus Project</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>