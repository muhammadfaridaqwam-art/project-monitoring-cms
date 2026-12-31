<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Mpdf\Mpdf;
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
            'github_link' => ['nullable', 'url', 'max:2048', 'regex:/^https?:\/\/(www\.)?github\.com\/.+/i'],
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
            'github_link' => ['nullable', 'url', 'max:2048', 'regex:/^https?:\/\/(www\.)?github\.com\/.+/i'],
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

        if (! class_exists(Spreadsheet::class)) {
            return $this->nativeExcelDownload($projects, $exportedAt);
        }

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
            'LINK',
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
                $this->excelLinkText($project),
            ], null, 'A'.$row);
            $sheet->getStyle('A'.$row.':I'.$row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle('A'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('I'.$row)->getAlignment()->setWrapText(true);

            if ($project->gdrive_link) {
                $sheet->getCell('I'.$row)->getHyperlink()->setUrl($project->gdrive_link);
            } elseif ($project->github_link) {
                $sheet->getCell('I'.$row)->getHyperlink()->setUrl($project->github_link);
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

        $viewData = [
            'projects' => $projects,
            'summary' => $summary,
            'exportedAt' => $exportedAt,
        ];
        $filename = 'Project_Monitoring_'.$exportedAt->format('Y-m-d').'.pdf';

        if (class_exists(Mpdf::class)) {
            $tempDir = storage_path('app/mpdf');
            if (! is_dir($tempDir)) {
                mkdir($tempDir, 0775, true);
            }
            $pdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4-L',
                'tempDir' => $tempDir,
            ]);
            $pdf->SetTitle('Project Monitoring - Daftar Project');
            $pdf->SetAuthor('Project Monitoring');
            $pdf->WriteHTML(view('exports.projects-pdf', $viewData)->render());
            $pdfBytes = $pdf->Output('', 'S');

            return response($pdfBytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        if (app()->bound('dompdf.wrapper')) {
            $pdf = app('dompdf.wrapper')->loadView('exports.projects-pdf', $viewData);
            $pdf->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        }

        if (class_exists(Dompdf::class)) {
            $pdf = new Dompdf;
            $pdf->loadHtml(view('exports.projects-pdf', $viewData)->render());
            $pdf->setPaper('A4', 'landscape');
            $pdf->render();
            $pdfBytes = $pdf->output();
        } else {
            $pdfBytes = $this->nativePdf($projects, $summary, $exportedAt);
        }

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function nativeExcelDownload(Collection $projects, $exportedAt)
    {
        return response()->streamDownload(function () use ($projects, $exportedAt) {
            echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
            echo '<head><meta charset="UTF-8"><meta name="ProgId" content="Excel.Sheet"><style>';
            echo 'body{font-family:Calibri,Arial,sans-serif;color:#121012;font-size:10pt;}';
            echo 'table{border-collapse:collapse;width:100%;}';
            echo '.title{font-size:18pt;font-weight:bold;color:#ffffff;background:#09234f;text-align:center;height:34px;}';
            echo '.date{font-size:10pt;color:#595959;text-align:center;height:24px;}';
            echo 'th{background:#09234f;color:#ffffff;font-weight:bold;text-align:center;vertical-align:middle;border:1px solid #09234f;height:28px;}';
            echo 'td{border:1px solid #d9dee8;vertical-align:top;padding:5px;white-space:normal;}';
            echo 'tr.even td{background:#f5f7fa;}';
            echo '.no{text-align:center;width:38px;}';
            echo '.name{width:170px;}.team{width:130px;}.contact{width:110px;}.status{width:95px;text-align:center;}.detail{width:230px;}.drive{width:120px;text-align:center;}';
            echo 'a{color:#09234f;text-decoration:underline;font-weight:bold;}';
            echo '</style></head><body>';
            echo '<table><tr><td colspan="9" class="title">PROJECT MONITORING</td></tr>';
            echo '<tr><td colspan="9" class="date">Tanggal export: '.$exportedAt->format('d-m-Y H:i').'</td></tr>';
            echo '<tr><td colspan="9">&nbsp;</td></tr>';
            echo '<tr><th>NO</th><th>NAMA PROJECT</th><th>TIM AWAL</th><th>KONTAK AWAL</th><th>TIM LANJUTAN</th><th>KONTAK LANJUTAN</th><th>STATUS</th><th>DETAIL STATUS</th><th>LINK</th></tr>';
            foreach ($projects->values() as $index => $project) {
                $rowClass = $index % 2 === 1 ? ' class="even"' : '';
                echo '<tr'.$rowClass.'>';
                echo '<td class="no">'.$this->xlsEscape($index + 1).'</td>';
                echo '<td class="name">'.$this->xlsEscape($project->nama_project).'</td>';
                echo '<td class="team">'.$this->xlsEscape($project->nama_tim_awal).'</td>';
                echo '<td class="contact">'.$this->xlsEscape($project->kontak_tim_awal ?: '-').'</td>';
                echo '<td class="team">'.$this->xlsEscape($project->nama_tim_lanjutan ?: '-').'</td>';
                echo '<td class="contact">'.$this->xlsEscape($project->kontak_tim_lanjutan ?: '-').'</td>';
                echo '<td class="status">'.$this->xlsEscape($project->status).'</td>';
                echo '<td class="detail">'.$this->xlsEscape($project->status_detail ?: '-').'</td>';
                echo '<td class="drive">'.$this->xlsLinkHtml($project).'</td>';
                echo '</tr>';
            }
            echo '</table></body></html>';
        }, 'Project_Monitoring_'.$exportedAt->format('Y-m-d').'.xls', [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    private function xlsEscape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function excelLinkText(Project $project): string
    {
        $links = [];
        if ($project->gdrive_link) {
            $links[] = 'Drive: '.$project->gdrive_link;
        }
        if ($project->github_link) {
            $links[] = 'GitHub: '.$project->github_link;
        }

        return $links ? implode("\n", $links) : '-';
    }

    private function xlsLinkHtml(Project $project): string
    {
        $links = [];
        if ($project->gdrive_link) {
            $links[] = '<a href="'.$this->xlsEscape($project->gdrive_link).'">Google Drive</a>';
        }
        if ($project->github_link) {
            $links[] = '<a href="'.$this->xlsEscape($project->github_link).'">GitHub</a>';
        }

        return $links ? implode(' | ', $links) : '-';
    }

    private function nativePdf(Collection $projects, array $summary, $exportedAt): string
    {
        $pageWidth = 841.89;
        $pageHeight = 595.28;
        $margin = 36;
        $tableTop = 132;
        $columnWidths = [24, 135, 82, 68, 82, 68, 62, 145, 104];
        $headers = ['NO', 'NAMA PROJECT', 'TIM AWAL', 'KONTAK AWAL', 'TIM LANJUTAN', 'KONTAK LANJUTAN', 'STATUS', 'DETAIL STATUS', 'LINK'];
        $pages = [];
        $pageRows = [];
        $currentRows = [];
        $currentHeight = 0;

        foreach ($projects->values() as $index => $project) {
            $row = [
                $index + 1,
                $project->nama_project,
                $project->nama_tim_awal,
                $project->kontak_tim_awal ?: '-',
                $project->nama_tim_lanjutan ?: '-',
                $project->kontak_tim_lanjutan ?: '-',
                $project->status,
                $project->status_detail ?: '-',
                $this->nativePdfLinkText($project),
            ];
            $rowHeight = $this->pdfRowHeight($row, $columnWidths);
            if ($currentRows && $currentHeight + $rowHeight > $pageHeight - $tableTop - 48) {
                $pageRows[] = $currentRows;
                $currentRows = [];
                $currentHeight = 0;
            }
            $currentRows[] = [$row, $rowHeight, $project->gdrive_link, $project->github_link];
            $currentHeight += $rowHeight;
        }
        if ($currentRows) {
            $pageRows[] = $currentRows;
        }

        foreach ($pageRows as $pageIndex => $rows) {
            $pages[] = $this->nativePdfPage($rows, $headers, $columnWidths, $summary, $exportedAt, $pageIndex + 1, count($pageRows), $pageWidth, $pageHeight, $margin, $tableTop);
        }

        return $this->nativePdfDocument($pages, $pageWidth, $pageHeight);
    }

    private function nativePdfLinkText(Project $project): string
    {
        $links = [];
        if ($project->gdrive_link) {
            $links[] = 'DRIVE';
        }
        if ($project->github_link) {
            $links[] = 'GITHUB';
        }

        return $links ? implode(' / ', $links) : '-';
    }

    private function pdfRowHeight(array $row, array $columnWidths): float
    {
        $height = 16;
        foreach ($row as $index => $value) {
            $chars = max(1, (int) floor($columnWidths[$index] / 4.2));
            $lines = count($this->pdfWrapText((string) $value, $chars));
            $height = max($height, $lines * 8.5 + 6);
        }

        return $height;
    }

    private function pdfWrapText(string $text, int $chars): array
    {
        $text = $this->pdfAscii($text);

        return explode("\n", wordwrap($text, max(1, $chars), "\n", true));
    }

    private function pdfAscii(string $text): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);

        $ascii = $ascii !== false ? $ascii : $text;

        return strtoupper(preg_replace('/[^A-Za-z0-9 ]/', ' ', $ascii));
    }

    private function nativePdfPage(array $rows, array $headers, array $columnWidths, array $summary, $exportedAt, int $pageNumber, int $pageCount, float $pageWidth, float $pageHeight, float $margin, float $tableTop): array
    {
        $commands = [];
        $annotations = [];
        $commands[] = 'BT /F3 16 Tf '.$margin.' '.($pageHeight - 42).' Tm (PROJECT MONITORING) Tj ET';
        $commands[] = 'BT /F3 8 Tf '.$margin.' '.($pageHeight - 58).' Tm (CONTROL CENTER) Tj ET';
        $commands[] = 'BT /F3 12 Tf '.$margin.' '.($pageHeight - 78).' Tm (DAFTAR PROJECT) Tj ET';
        $dateText = 'Tanggal export: '.$exportedAt->format('d-m-Y H:i');
        $commands[] = 'BT /F3 8 Tf '.($pageWidth - $margin - 120).' '.($pageHeight - 78).' Tm ('.$this->pdfEscape($dateText).') Tj ET';

        $summaryLabels = ['TOTAL PROJECT', 'PROJECT SELESAI', 'ON PROGRESS', 'BELUM DIMULAI'];
        $summaryValues = [$summary['total'], $summary['completed'], $summary['in_progress'], $summary['pending']];
        $summaryWidth = ($pageWidth - $margin * 2) / 4;
        foreach ($summaryLabels as $index => $label) {
            $x = $margin + $summaryWidth * $index;
            $commands[] = 'BT /F3 7 Tf '.($x + 5).' '.($pageHeight - 103).' Tm ('.$this->pdfEscape($label).') Tj ET';
            $commands[] = 'BT /F3 12 Tf '.($x + 5).' '.($pageHeight - 111).' Tm ('.$summaryValues[$index].') Tj ET';
        }

        $x = $margin;
        $y = $tableTop;
        foreach ($headers as $index => $header) {
            $width = $columnWidths[$index];
            $commands[] = 'BT /F3 6.5 Tf '.($x + 3).' '.($pageHeight - $y - 12).' Tm ('.$this->pdfEscape($header).') Tj ET';
            $x += $width;
        }
        $y += 18;

        foreach ($rows as $rowIndex => $rowData) {
            [$row, $rowHeight, $driveLink, $githubLink] = $rowData;
            $x = $margin;
            $x = $margin;
            foreach ($row as $index => $value) {
                $width = $columnWidths[$index];
                $lines = $this->pdfWrapText((string) $value, max(1, (int) floor($width / 4.2)));
                foreach ($lines as $lineIndex => $line) {
                    $textY = $pageHeight - $y - 10 - $lineIndex * 8.5;
                    $commands[] = 'BT /F3 7 Tf '.($x + 3).' '.$textY.' Tm ('.$this->pdfEscape($line).') Tj ET';
                }
                if ($index === 8 && $driveLink) {
                    $annotations[] = [$x + 3, $pageHeight - $y - $rowHeight + 2, $x + $width / 2 - 3, $pageHeight - $y - 2, $driveLink];
                }
                if ($index === 8 && $githubLink) {
                    $annotations[] = [$x + $width / 2 + 3, $pageHeight - $y - $rowHeight + 2, $x + $width - 3, $pageHeight - $y - 2, $githubLink];
                }
                $x += $width;
            }
            $y += $rowHeight;
        }

        $commands[] = 'BT /F3 7 Tf '.($pageWidth - $margin - 70).' 18 Tm (Halaman '.$pageNumber.' dari '.$pageCount.') Tj ET';

        return [
            'content' => implode("\n", $commands),
            'annotations' => $annotations,
        ];
    }

    private function nativePdfDocument(array $pages, float $pageWidth, float $pageHeight): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $pageIds = [];
        $contentIds = [];
        foreach ($pages as $index => $_page) {
            $pageIds[] = 43 + $index * 2;
            $contentIds[] = 44 + $index * 2;
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', array_map(fn ($id) => $id.' 0 R', $pageIds)).'] /Count '.count($pages).' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $fontObjects = $this->nativePdfVectorFontObjects();
        foreach ($fontObjects as $id => $object) {
            $objects[$id] = $object;
        }

        $annotationId = 44 + count($pages) * 2;
        $annotationIds = [];
        foreach ($pages as $pageIndex => $page) {
            $pageAnnotationIds = [];
            foreach ($page['annotations'] as $_annotation) {
                $pageAnnotationIds[] = $annotationId;
                $annotationIds[$annotationId] = $_annotation;
                $annotationId++;
            }
            $annots = $pageAnnotationIds ? ' /Annots ['.implode(' ', array_map(fn ($id) => $id.' 0 R', $pageAnnotationIds)).']' : '';
            $objects[$pageIds[$pageIndex]] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.$pageWidth.' '.$pageHeight.'] /Resources << /Font << /F3 5 0 R >> >> /Contents '.$contentIds[$pageIndex].' 0 R'.$annots.' >>';
            $stream = $page['content'];
            $objects[$contentIds[$pageIndex]] = '<< /Length '.strlen($stream).' >>'."\nstream\n".$stream."\nendstream";
        }

        foreach ($annotationIds as $id => $annotation) {
            [$x1, $y1, $x2, $y2, $url] = $annotation;
            $uri = rawurlencode($url);
            $objects[$id] = '<< /Type /Annot /Subtype /Link /Rect ['.$x1.' '.$y1.' '.$x2.' '.$y2.'] /Border [0 0 0] /A << /S /URI /URI ('.$this->pdfEscapeUrl($uri).') >> >>';
        }

        ksort($objects);
        $maxObjectId = max(array_keys($objects));
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$object."\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".($maxObjectId + 1)."\n0000000000 65535 f \n";
        for ($id = 1; $id <= $maxObjectId; $id++) {
            if (isset($offsets[$id])) {
                $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
            } else {
                $pdf .= "0000000000 00000 f \n";
            }
        }
        $pdf .= "trailer\n<< /Size ".($maxObjectId + 1)." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }

    private function pdfEscape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $this->pdfAscii($text));
    }

    private function pdfEscapeUrl(string $url): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $url);
    }

    private function nativePdfVectorFontObjects(): array
    {
        $patterns = [
            ' ' => ['000', '000', '000', '000', '000'],
            '0' => ['111', '101', '101', '101', '111'],
            '1' => ['010', '110', '010', '010', '111'],
            '2' => ['111', '001', '111', '100', '111'],
            '3' => ['111', '001', '111', '001', '111'],
            '4' => ['101', '101', '111', '001', '001'],
            '5' => ['111', '100', '111', '001', '111'],
            '6' => ['111', '100', '111', '101', '111'],
            '7' => ['111', '001', '010', '010', '010'],
            '8' => ['111', '101', '111', '101', '111'],
            '9' => ['111', '101', '111', '001', '111'],
            'A' => ['010', '101', '111', '101', '101'],
            'B' => ['110', '101', '110', '101', '110'],
            'C' => ['111', '100', '100', '100', '111'],
            'D' => ['110', '101', '101', '101', '110'],
            'E' => ['111', '100', '111', '100', '111'],
            'F' => ['111', '100', '111', '100', '100'],
            'G' => ['111', '100', '101', '101', '111'],
            'H' => ['101', '101', '111', '101', '101'],
            'I' => ['111', '010', '010', '010', '111'],
            'J' => ['001', '001', '001', '101', '111'],
            'K' => ['101', '101', '110', '101', '101'],
            'L' => ['100', '100', '100', '100', '111'],
            'M' => ['101', '111', '111', '101', '101'],
            'N' => ['110', '101', '101', '101', '101'],
            'O' => ['111', '101', '101', '101', '111'],
            'P' => ['110', '101', '110', '100', '100'],
            'Q' => ['111', '101', '101', '111', '001'],
            'R' => ['110', '101', '110', '101', '101'],
            'S' => ['111', '100', '111', '001', '111'],
            'T' => ['111', '010', '010', '010', '010'],
            'U' => ['101', '101', '101', '101', '111'],
            'V' => ['101', '101', '101', '101', '010'],
            'W' => ['101', '101', '111', '111', '101'],
            'X' => ['101', '101', '010', '101', '101'],
            'Y' => ['101', '101', '010', '010', '010'],
            'Z' => ['111', '001', '010', '100', '111'],
        ];
        $charProcs = [];
        $differences = ['32 /space'];
        $objectId = 6;
        $charProcMap = [];

        foreach ($patterns as $character => $rows) {
            $name = $character === ' ' ? 'space' : ($character >= '0' && $character <= '9' ? 'digit_'.$character : 'letter_'.$character);
            $charProcMap[$character] = $name;
            $charProcs[$name] = $objectId.' 0 R';
            $objectId++;
        }

        $objects = [];
        $objects[5] = '<< /Type /Font /Subtype /Type3 /FontBBox [0 0 3 5] /FontMatrix [0.2 0 0 0.2 0 0] /CharProcs << '.implode(' ', array_map(fn ($name, $id) => '/'.$name.' '.$id, array_keys($charProcs), array_values($charProcs))).' >> /Encoding << /Type /Encoding /Differences [32 /space 48 /digit_0 49 /digit_1 50 /digit_2 51 /digit_3 52 /digit_4 53 /digit_5 54 /digit_6 55 /digit_7 56 /digit_8 57 /digit_9 65 /letter_A 66 /letter_B 67 /letter_C 68 /letter_D 69 /letter_E 70 /letter_F 71 /letter_G 72 /letter_H 73 /letter_I 74 /letter_J 75 /letter_K 76 /letter_L 77 /letter_M 78 /letter_N 79 /letter_O 80 /letter_P 81 /letter_Q 82 /letter_R 83 /letter_S 84 /letter_T 85 /letter_U 86 /letter_V 87 /letter_W 88 /letter_X 89 /letter_Y 90 /letter_Z] >> /FirstChar 32 /LastChar 90 /Widths ['.implode(' ', array_fill(0, 59, '3')).'] >>';

        $objectId = 6;
        foreach ($patterns as $character => $rows) {
            $stream = '';
            foreach ($rows as $row => $bits) {
                foreach (str_split($bits) as $column => $bit) {
                    if ($bit === '1') {
                        $stream .= $column.' '.(4 - $row).' 1 1 re f'."\n";
                    }
                }
            }
            $objects[$objectId] = '<< /Length '.strlen($stream).' >>'."\nstream\n".$stream.'endstream';
            $objectId++;
        }

        return $objects;
    }

    private function xlsxContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
<Default Extension="xml" ContentType="application/xml"/>
<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>
<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>
</Types>';
    }

    private function xlsxRootRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>
<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>
</Relationships>';
    }

    private function xlsxAppPropertiesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes"><Application>Project Monitoring</Application></Properties>';
    }

    private function xlsxCorePropertiesXml($exportedAt): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"><dc:creator xmlns:dc="http://purl.org/dc/elements/1.1/">Project Monitoring</dc:creator><dcterms:created xsi:type="dcterms:W3CDTF">'.$exportedAt->toIso8601String().'</dcterms:created></cp:coreProperties>';
    }

    private function xlsxWorkbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Daftar Project" sheetId="1" r:id="rId1"/></sheets></workbook>';
    }

    private function xlsxWorkbookRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    }

    private function xlsxStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="16"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>
<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF09234F"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF5F7FA"/><bgColor indexed="64"/></patternFill></fill></fills>
<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFD9DEE8"/></left><right style="thin"><color rgb="FFD9DEE8"/></right><top style="thin"><color rgb="FFD9DEE8"/></top><bottom style="thin"><color rgb="FFD9DEE8"/></bottom><diagonal/></border></borders>
<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
<cellXfs count="8">
<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>
<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>
<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>
<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="top" wrapText="1"/></xf>
</cellXfs>
</styleSheet>';
    }

    private function xlsxWorksheetXml(Collection $projects, $exportedAt): string
    {
        $rows = [];
        $headers = ['NO', 'NAMA PROJECT', 'TIM AWAL', 'KONTAK AWAL', 'TIM LANJUTAN', 'KONTAK LANJUTAN', 'STATUS', 'DETAIL STATUS', 'GOOGLE DRIVE'];
        $rows[] = $this->xlsxRowXml(1, ['PROJECT MONITORING'], 1);
        $rows[] = $this->xlsxRowXml(2, ['Tanggal export: '.$exportedAt->format('d-m-Y H:i')], 2);
        $rows[] = $this->xlsxRowXml(4, $headers, 3);

        foreach ($projects->values() as $index => $project) {
            $style = $index % 2 === 0 ? 4 : 5;
            $rowValues = [
                $index + 1,
                $project->nama_project,
                $project->nama_tim_awal,
                $project->kontak_tim_awal ?: '-',
                $project->nama_tim_lanjutan ?: '-',
                $project->kontak_tim_lanjutan ?: '-',
                $project->status,
                $project->status_detail ?: '-',
                $project->gdrive_link ?: '-',
            ];
            $cells = [];
            foreach (array_values($rowValues) as $columnIndex => $value) {
                $cellStyle = $style;
                if ($columnIndex === 0) {
                    $cellStyle = 6;
                } elseif ($columnIndex === 8) {
                    $cellStyle = 7;
                }
                $cells[] = $this->xlsxCellXml($columnIndex, $index + 5, $value, $cellStyle);
            }
            $rows[] = '<row r="'.($index + 5).'">'.implode('', $cells).'</row>';
        }

        $hyperlinks = [];
        foreach ($projects->values() as $index => $project) {
            if ($project->gdrive_link) {
                $hyperlinks[] = '<hyperlink ref="I'.($index + 5).'" r:id="rId'.($index + 1).'"/>';
            }
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheetViews><sheetView workbookViewId="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols><col min="1" max="1" width="6" customWidth="1"/><col min="2" max="2" width="28" customWidth="1"/><col min="3" max="3" width="20" customWidth="1"/><col min="4" max="4" width="18" customWidth="1"/><col min="5" max="5" width="20" customWidth="1"/><col min="6" max="6" width="18" customWidth="1"/><col min="7" max="7" width="14" customWidth="1"/><col min="8" max="8" width="38" customWidth="1"/><col min="9" max="9" width="32" customWidth="1"/></cols><sheetData>'.implode('', $rows).'</sheetData><mergeCells count="2"><mergeCell ref="A1:I1"/><mergeCell ref="A2:I2"/></mergeCells><autoFilter ref="A4:I'.($projects->count() + 4).'"/><hyperlinks>'.implode('', $hyperlinks).'</hyperlinks></worksheet>';
    }

    private function xlsxRowXml(int $rowNumber, array $values, int $style): string
    {
        $cells = [];
        foreach (array_values($values) as $index => $value) {
            $cells[] = $this->xlsxCellXml($index, $rowNumber, $value, $style);
        }

        return '<row r="'.$rowNumber.'">'.implode('', $cells).'</row>';
    }

    private function xlsxCellXml(int $columnIndex, int $rowNumber, $value, int $style): string
    {
        $column = chr(65 + $columnIndex);

        return '<c r="'.$column.$rowNumber.'" s="'.$style.'" t="inlineStr"><is><t>'.htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
    }

    private function xlsxWorksheetRelationshipsXml(Collection $projects): string
    {
        $relationships = [];
        foreach ($projects->values() as $index => $project) {
            if ($project->gdrive_link) {
                $relationships[] = '<Relationship Id="rId'.($index + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/hyperlink" Target="'.htmlspecialchars($project->gdrive_link, ENT_XML1 | ENT_QUOTES, 'UTF-8').'" TargetMode="External"/>';
            }
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.implode('', $relationships).'</Relationships>';
    }
}
