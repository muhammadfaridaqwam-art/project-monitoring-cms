<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ProjectController extends Controller
{
    private function summaryForProjects(Collection $projects): array
    {
        return [
            'total' => $projects->count(),
            'completed' => $projects->filter(function ($project) {
                $status = strtolower(trim($project->status));

                return $status === 'selesai' || str_starts_with($status, 'sudah selesai');
            })->count(),
            'in_progress' => $projects->filter(function ($project) {
                return str_starts_with(strtolower(trim($project->status)), 'on progres');
            })->count(),
            'pending' => $projects->filter(function ($project) {
                return str_starts_with(strtolower(trim($project->status)), 'belum dimulai');
            })->count(),
        ];
    }

    private function filteredProjectsQuery(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['in_progress', 'completed'])],
        ]);

        return Project::query()
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    foreach (['nama_project', 'nama_tim_awal', 'nama_tim_lanjutan'] as $column) {
                        $query->orWhere($column, 'like', '%'.$search.'%');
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
            });
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['in_progress', 'completed'])],
            'per_page' => ['nullable', Rule::in([10, 25, 50])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $filteredQuery = Project::query()
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    foreach (['nama_project', 'nama_tim_awal', 'nama_tim_lanjutan'] as $column) {
                        $query->orWhere($column, 'like', '%'.$search.'%');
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
            });

        $summary = [
            'total' => Project::query()->count(),
            'in_progress' => Project::query()->whereRaw('LOWER(status) LIKE ?', ['on progres%'])->count(),
            'completed' => Project::query()
                ->where(function ($query) {
                    $query->whereRaw('LOWER(status) = ?', ['selesai'])
                        ->orWhereRaw('LOWER(status) LIKE ?', ['sudah selesai%']);
                })
                ->count(),
        ];
        $summary['pending'] = Project::query()
            ->whereRaw('LOWER(status) LIKE ?', ['belum dimulai%'])
            ->count();

        $projects = (clone $filteredQuery)
            ->orderBy('id', 'asc')
            ->paginate((int) ($filters['per_page'] ?? 10))
            ->appends($filters);

        if ($projects->currentPage() > $projects->lastPage()) {
            $filters['page'] = $projects->lastPage();

            return redirect()->route('projects.index', $filters);
        }

        return view('projects.index', compact('projects', 'summary'));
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

        return redirect()
            ->route('projects.index', Arr::only($request->query(), ['search', 'status', 'per_page', 'page']))
            ->with('success', 'Project berhasil diperbarui.');
    }

    public function destroy(Request $request, Project $project)
    {
        $project->delete();

        return redirect()
            ->route('projects.index', Arr::only($request->query(), ['search', 'status', 'per_page', 'page']))
            ->with('success', 'Project berhasil dihapus.');
    }

    public function exportExcel(Request $request)
    {
        $projects = $this->filteredProjectsQuery($request)
            ->orderBy('id')
            ->get();

        if ($projects->isEmpty()) {
            return redirect()
                ->route('projects.index', Arr::only($request->query(), ['search', 'status', 'per_page', 'page']))
                ->with('export_error', 'Tidak ada data project yang dapat diekspor.');
        }

        $exportedAt = now();
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daftar Project');

        $sheet->mergeCells('A1:I1');
        $sheet->setCellValue('A1', 'PROJECT MONITORING');
        $sheet->mergeCells('A2:I2');
        $sheet->setCellValue('A2', 'Tanggal export: '.$exportedAt->format('d-m-Y H:i'));

        $sheet->getStyle('A1:I2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF09234F');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        $headers = [
            'NO',
            'NAMA PROJECT',
            'TIM AWAL',
            'KONTAK AWAL',
            'TIM LANJUTAN',
            'KONTAK LANJUTAN',
            'STATUS',
            'DETAIL STATUS',
            'GOOGLE DRIVE',
        ];
        $sheet->fromArray($headers, null, 'A4');
        $sheet->getStyle('A4:I4')->getFont()->setBold(true)->setSize(10)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A4:I4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF09234F');
        $sheet->getStyle('A4:I4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A4:I4')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->setAutoFilter('A4:I'.($projects->count() + 4));

        foreach ($projects->values() as $index => $project) {
            $row = $index + 5;
            $sheet->fromArray([
                $index + 1,
                $project->nama_project,
                $project->nama_tim_awal,
                $project->kontak_tim_awal ?: '-',
                $project->nama_tim_lanjutan ?: '-',
                $project->kontak_tim_lanjutan ?: '-',
                $project->status,
                $project->status_detail ?: '-',
                $project->gdrive_link ?: '-',
            ], null, 'A'.$row);
            $sheet->getStyle('A'.$row.':I'.$row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle('A'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('I'.$row)->getAlignment()->setWrapText(true);

            if ($project->gdrive_link) {
                $sheet->getCell('I'.$row)->getHyperlink()->setUrl($project->gdrive_link);
            }
        }

        foreach (range('A', 'I') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->freezePane('A5');
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(4)->setRowHeight(22);

        $filename = 'Project_Monitoring_'.$exportedAt->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $projects = $this->filteredProjectsQuery($request)
            ->orderBy('id')
            ->get();

        if ($projects->isEmpty()) {
            return redirect()
                ->route('projects.index', Arr::only($request->query(), ['search', 'status', 'per_page', 'page']))
                ->with('export_error', 'Tidak ada data project yang dapat diekspor.');
        }

        $exportedAt = now();
        $summary = $this->summaryForProjects($projects);

        $pdf = app('dompdf.wrapper')->loadView('exports.projects-pdf', [
            'projects' => $projects,
            'summary' => $summary,
            'exportedAt' => $exportedAt,
        ]);
        $pdf->setPaper('a4', 'landscape');

        return $pdf->download('Project_Monitoring_'.$exportedAt->format('Y-m-d').'.pdf');
    }
}
