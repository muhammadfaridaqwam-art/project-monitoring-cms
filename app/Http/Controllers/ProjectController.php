<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Dompdf\Dompdf;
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

        if (! class_exists(Spreadsheet::class)) {
            return $this->nativeXlsxDownload($projects, $exportedAt);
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

        $viewData = [
            'projects' => $projects,
            'summary' => $summary,
            'exportedAt' => $exportedAt,
        ];
        $filename = 'Project_Monitoring_'.$exportedAt->format('Y-m-d').'.pdf';

        if (app()->bound('dompdf.wrapper')) {
            $pdf = app('dompdf.wrapper')->loadView('exports.projects-pdf', $viewData);
            $pdf->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        }

        $pdf = new Dompdf;
        $pdf->loadHtml(view('exports.projects-pdf', $viewData)->render());
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function nativeXlsxDownload(Collection $projects, $exportedAt)
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx');

        if (! $tempFile || ! class_exists('ZipArchive')) {
            return response()->streamDownload(function () use ($projects) {
                $output = fopen('php://output', 'w');
                fputcsv($output, ['NO', 'NAMA PROJECT', 'TIM AWAL', 'KONTAK AWAL', 'TIM LANJUTAN', 'KONTAK LANJUTAN', 'STATUS', 'DETAIL STATUS', 'GOOGLE DRIVE']);
                foreach ($projects->values() as $index => $project) {
                    fputcsv($output, [
                        $index + 1,
                        $project->nama_project,
                        $project->nama_tim_awal,
                        $project->kontak_tim_awal ?: '-',
                        $project->nama_tim_lanjutan ?: '-',
                        $project->kontak_tim_lanjutan ?: '-',
                        $project->status,
                        $project->status_detail ?: '-',
                        $project->gdrive_link ?: '-',
                    ]);
                }
                fclose($output);
            }, 'Project_Monitoring_'.$exportedAt->format('Y-m-d').'.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $zip = new \ZipArchive;
        $zip->open($tempFile, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $this->xlsxContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->xlsxRootRelationshipsXml());
        $zip->addFromString('docProps/app.xml', $this->xlsxAppPropertiesXml());
        $zip->addFromString('docProps/core.xml', $this->xlsxCorePropertiesXml($exportedAt));
        $zip->addFromString('xl/workbook.xml', $this->xlsxWorkbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->xlsxWorkbookRelationshipsXml());
        $zip->addFromString('xl/styles.xml', $this->xlsxStylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->xlsxWorksheetXml($projects, $exportedAt));
        $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $this->xlsxWorksheetRelationshipsXml($projects));
        $zip->close();

        return response()->streamDownload(function () use ($tempFile) {
            readfile($tempFile);
            unlink($tempFile);
        }, 'Project_Monitoring_'.$exportedAt->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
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
