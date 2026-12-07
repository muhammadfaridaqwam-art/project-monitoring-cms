<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['in_progress', 'completed'])],
        ]);

        $projects = Project::query()
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    foreach (['nama_project', 'nama_tim_awal', 'nama_tim_lanjutan'] as $column) {
                        $query->orWhere($column, 'like', '%' . $search . '%');
                    }
                });
            })
            ->when($filters['status'] ?? null, function ($query, $status) {
                if ($status === 'in_progress') {
                    $query->whereRaw('LOWER(status) LIKE ?', ['on progres%']);
                } else {
                    $query->where(function ($query) {
                        $query->whereRaw('LOWER(status) = ?', ['selesai'])
                            ->orWhereRaw('LOWER(status) LIKE ?', ['sudah selesai%']);
                    });
                }
            })
            ->orderBy('id', 'asc')
            ->get();

        return view('projects.index', compact('projects'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_project' => 'required|string|max:255',
            'nama_tim_awal' => 'required|string|max:255',
            'kontak_tim_awal' => 'nullable|string|max:255',
            'nama_tim_lanjutan' => 'nullable|string|max:255',
            'kontak_tim_lanjutan' => 'nullable|string|max:255',
            'status' => ['required', Rule::in(['On progres', 'Selesai'])],
            'status_detail' => 'nullable|string|max:2000',
            'gdrive_link' => 'nullable|url',
        ]);

        Project::create($validated);

        return redirect()->route('projects.index')->with('success', 'Project berhasil ditambahkan.');
    }

    public function edit(Project $project)
    {
        return view('projects.edit', compact('project'));
    }

    public function update(Request $request, Project $project)
    {
        $validated = $request->validate([
            'nama_project' => 'required|string|max:255',
            'nama_tim_awal' => 'required|string|max:255',
            'kontak_tim_awal' => 'nullable|string|max:255',
            'nama_tim_lanjutan' => 'nullable|string|max:255',
            'kontak_tim_lanjutan' => 'nullable|string|max:255',
            'status' => ['required', Rule::in(['On progres', 'Selesai'])],
            'status_detail' => 'nullable|string|max:2000',
            'gdrive_link' => 'nullable|url',
        ]);

        $project->update($validated);

        return redirect()->route('projects.index')->with('success', 'Project berhasil diperbarui.');
    }

    public function destroy(Project $project)
    {
        $project->delete();
        return redirect()->route('projects.index')->with('success', 'Project berhasil dihapus.');
    }
}