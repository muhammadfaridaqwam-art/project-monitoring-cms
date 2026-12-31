<?php

namespace Tests\Feature;

use App\Http\Controllers\ProjectController;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mpdf\Mpdf;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use ReflectionMethod;
use Tests\TestCase;

class ProjectIndexFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_it_searches_project_and_team_names(): void
    {
        Project::create([
            'nama_project' => 'Website Koperasi',
            'nama_tim_awal' => 'Tim Alpha',
            'nama_tim_lanjutan' => 'Tim Beta',
            'status' => 'on progres',
        ]);
        Project::create([
            'nama_project' => 'Aplikasi Inventaris',
            'nama_tim_awal' => 'Tim Gamma',
            'status' => 'on progres',
        ]);

        foreach (['Website', 'Alpha', 'Beta'] as $search) {
            $this->get('/?search='.$search)
                ->assertOk()
                ->assertSee('Website Koperasi')
                ->assertDontSee('Aplikasi Inventaris');
        }
    }

    public function test_it_filters_projects_by_progress_or_completed_status(): void
    {
        Project::create([
            'nama_project' => 'Project Berjalan',
            'nama_tim_awal' => 'Tim Alpha',
            'status' => 'on progres',
        ]);
        Project::create([
            'nama_project' => 'Project Tuntas',
            'nama_tim_awal' => 'Tim Beta',
            'status' => 'Sudah selesai, potensi dikembangkan',
        ]);
        Project::create([
            'nama_project' => 'Project Selesai',
            'nama_tim_awal' => 'Tim Delta',
            'status' => 'Selesai',
        ]);

        $this->get('/?status=in_progress')
            ->assertOk()
            ->assertSee('Project Berjalan')
            ->assertDontSee('Project Tuntas');

        $this->get('/?status=completed')
            ->assertOk()
            ->assertSee('Project Tuntas')
            ->assertSee('Project Selesai')
            ->assertDontSee('Project Berjalan');
    }

    public function test_it_paginates_projects_with_a_continuing_row_number_and_applies_filters_before_pagination(): void
    {
        foreach (range(1, 21) as $number) {
            Project::create([
                'nama_project' => 'Project '.str_pad($number, 2, '0', STR_PAD_LEFT),
                'nama_tim_awal' => 'Tim Alpha',
                'status' => $number === 21 ? 'Selesai' : 'On progres',
            ]);
        }

        $this->get('/?page=2')
            ->assertOk()
            ->assertSee('Project 11')
            ->assertSee('Project 20')
            ->assertDontSee('Project 01')
            ->assertSee('Menampilkan 11–20 dari 21 project')
            ->assertSee('aria-current="page"', false);

        $this->get('/?page=99')
            ->assertRedirect(route('projects.index', ['page' => 3]));

        $this->get('/?per_page=10&page=1&search=Project+21&status=completed')
            ->assertOk()
            ->assertSee('Project 21')
            ->assertDontSee('Project 20')
            ->assertSee('Menampilkan 1–1 dari 1 project');

        $this->get('/?search=No+matching+project')
            ->assertOk()
            ->assertSee('Tidak ada project yang cocok');
    }

    public function test_new_projects_can_only_use_the_two_project_statuses(): void
    {
        $this->post(route('projects.store'), [
            'nama_project' => 'Project Baru',
            'nama_tim_awal' => 'Tim Alpha',
            'status' => 'Selesai',
            'status_detail' => 'Menunggu implementasi lanjutan',
            'gdrive_link' => 'https://drive.google.com/drive/folders/project-baru',
            'github_link' => 'https://github.com/project-monitoring/project-baru',
        ])->assertRedirect(route('projects.index'));

        $project = Project::where('nama_project', 'Project Baru')->firstOrFail();

        $this->assertDatabaseHas('projects', [
            'nama_project' => 'Project Baru',
            'status' => 'Selesai',
            'status_detail' => 'Menunggu implementasi lanjutan',
            'gdrive_link' => 'https://drive.google.com/drive/folders/project-baru',
            'github_link' => 'https://github.com/project-monitoring/project-baru',
        ]);

        $this->get(route('projects.edit', $project))
            ->assertOk()
            ->assertSee('Menunggu implementasi lanjutan');

        $this->put(route('projects.update', $project).'?search=Project&status=completed&per_page=25&page=2', [
            'nama_project' => 'Project Baru',
            'nama_tim_awal' => 'Tim Alpha',
            'status' => 'Selesai',
            'status_detail' => 'Siap dikembangkan',
            'gdrive_link' => 'https://drive.google.com/drive/folders/project-baru',
            'github_link' => 'https://github.com/project-monitoring/project-baru',
        ])->assertRedirect(route('projects.index', [
            'search' => 'Project',
            'status' => 'completed',
            'per_page' => 25,
            'page' => 2,
        ]));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status_detail' => 'Siap dikembangkan',
            'gdrive_link' => 'https://drive.google.com/drive/folders/project-baru',
            'github_link' => 'https://github.com/project-monitoring/project-baru',
        ]);
        $this->get('/')
            ->assertOk()
            ->assertSee('Siap dikembangkan');

        $this->from(route('projects.index'))
            ->post(route('projects.store'), [
                'nama_project' => 'Project Status Bebas',
                'nama_tim_awal' => 'Tim Beta',
                'status' => 'Sudah selesai, potensi dikembangkan',
            ])
            ->assertSessionHasErrors('status');

        $this->from(route('projects.index'))
            ->post(route('projects.store'), [
                'nama_project' => 'Project GitHub Invalid',
                'nama_tim_awal' => 'Tim Beta',
                'status' => 'Selesai',
                'github_link' => 'https://example.com/project',
            ])
            ->assertSessionHasErrors('github_link');
    }

    public function test_it_renders_clickable_whatsapp_icons_for_each_available_contact(): void
    {
        Project::create([
            'nama_project' => 'Project Kontak',
            'nama_tim_awal' => 'Tim Alpha',
            'kontak_tim_awal' => '081234567890',
            'nama_tim_lanjutan' => 'Tim Beta',
            'kontak_tim_lanjutan' => 'wa.me/628765432100',
            'status' => 'On progres',
        ]);
        Project::create([
            'nama_project' => 'Project Tanpa Kontak',
            'nama_tim_awal' => 'Tim Gamma',
            'status' => 'Selesai',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSee('https://wa.me/628765432100', false)
            ->assertSee('fa-whatsapp', false)
            ->assertSee('Hubungi melalui WhatsApp')
            ->assertDontSee('Chat WhatsApp');
    }

    public function test_drive_and_github_links_share_one_project_link_column(): void
    {
        Project::create([
            'nama_project' => 'Project Link',
            'nama_tim_awal' => 'Tim Alpha',
            'status' => 'Selesai',
            'gdrive_link' => 'https://drive.google.com/drive/folders/project-link',
            'github_link' => 'https://github.com/project-monitoring/project-link',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Drive/GitHub')
            ->assertSee('data-label="Drive"', false)
            ->assertDontSee('data-label="Link"', false)
            ->assertDontSee('data-label="GitHub"', false)
            ->assertSee('https://drive.google.com/drive/folders/project-link', false)
            ->assertSee('https://github.com/project-monitoring/project-link', false)
            ->assertSee('Buka Google Drive')
            ->assertSee('Buka GitHub')
            ->assertSee('project-link-actions', false);

        $this->assertStringContainsString('flex-wrap: nowrap', file_get_contents(public_path('css/project-monitoring.css')));
    }

    public function test_drive_and_github_buttons_remain_visible_when_links_are_missing(): void
    {
        Project::create([
            'nama_project' => 'Project Tanpa Link',
            'nama_tim_awal' => 'Tim Alpha',
            'status' => 'Selesai',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Drive/GitHub')
            ->assertSee('Google Drive belum ditambahkan')
            ->assertSee('GitHub belum ditambahkan')
            ->assertSee('link-button-disabled', false)
            ->assertSee('aria-disabled="true"', false);
    }

    public function test_it_shows_real_project_summary_not_limited_by_active_filters(): void
    {
        Project::create([
            'nama_project' => 'Project Berjalan',
            'nama_tim_awal' => 'Tim Alpha',
            'status' => 'On progres',
        ]);
        Project::create([
            'nama_project' => 'Project Selesai',
            'nama_tim_awal' => 'Tim Beta',
            'status' => 'Selesai',
        ]);
        Project::create([
            'nama_project' => 'Project Tertunda',
            'nama_tim_awal' => 'Tim Gamma',
            'status' => 'Belum dimulai',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertViewHas('summary', [
                'total' => 3,
                'in_progress' => 1,
                'completed' => 1,
                'pending' => 1,
            ]);

        $this->get('/?status=in_progress')
            ->assertOk()
            ->assertViewHas('summary', [
                'total' => 3,
                'in_progress' => 1,
                'completed' => 1,
                'pending' => 1,
            ])
            ->assertSee('TOTAL PROJECT')
            ->assertSee('PROJECT SELESAI')
            ->assertSee('ON PROGRESS')
            ->assertSee('BELUM DIMULAI');
    }

    public function test_it_deletes_a_project(): void
    {
        $project = Project::create([
            'nama_project' => 'Project yang Dihapus',
            'nama_tim_awal' => 'Tim Alpha',
            'status' => 'on progres',
        ]);

        $this->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'))
            ->assertSessionHas('success', 'Project berhasil dihapus.');

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_it_exports_filtered_projects_to_excel(): void
    {
        Project::create([
            'nama_project' => 'Project Berjalan',
            'nama_tim_awal' => 'Tim Alpha',
            'status' => 'On progres',
        ]);
        Project::create([
            'nama_project' => 'Project Selesai',
            'nama_tim_awal' => 'Tim Beta',
            'status' => 'Selesai',
            'gdrive_link' => 'https://drive.google.com/drive/folders/project-selesai',
            'github_link' => 'https://github.com/project-monitoring/project-selesai',
        ]);

        $response = $this->get(route('projects.export.excel', ['status' => 'completed']))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=Project_Monitoring_'.now()->format('Y-m-d').'.xlsx');

        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($tempFile, $response->streamedContent());
        $spreadsheet = (new Xlsx)->load($tempFile);
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('LINK', $sheet->getCell('I4')->getValue());
        $this->assertStringContainsString('Drive: https://drive.google.com/drive/folders/project-selesai', $sheet->getCell('I5')->getValue());
        $this->assertStringContainsString('GitHub: https://github.com/project-monitoring/project-selesai', $sheet->getCell('I5')->getValue());
        $this->assertSame('https://drive.google.com/drive/folders/project-selesai', $sheet->getCell('I5')->getHyperlink()->getUrl());

        $spreadsheet->disconnectWorksheets();
        unlink($tempFile);
    }

    public function test_native_excel_fallback_contains_styled_project_and_drive_link(): void
    {
        Project::create([
            'nama_project' => 'Fallback Project',
            'nama_tim_awal' => 'Tim Alpha',
            'status' => 'Selesai',
            'gdrive_link' => 'https://drive.google.com/drive/folders/fallback-project',
            'github_link' => 'https://github.com/project-monitoring/fallback-project',
        ]);

        $controller = app(ProjectController::class);
        $method = new ReflectionMethod($controller, 'nativeExcelDownload');
        $method->setAccessible(true);
        $response = $method->invoke($controller, Project::query()->get(), now());

        ob_start();
        $response->getCallback()();
        $bytes = ob_get_clean();
        $this->assertStringContainsString('<table', $bytes);
        $this->assertStringContainsString('background:#09234f', $bytes);
        $this->assertStringContainsString('LINK', $bytes);
        $this->assertStringContainsString('Fallback Project', $bytes);
        $this->assertStringContainsString('href="https://drive.google.com/drive/folders/fallback-project"', $bytes);
        $this->assertStringContainsString('href="https://github.com/project-monitoring/fallback-project"', $bytes);
    }

    public function test_native_pdf_fallback_creates_a_valid_pdf(): void
    {
        Project::create([
            'nama_project' => 'Fallback PDF Project',
            'nama_tim_awal' => 'Tim Alpha',
            'status' => 'Selesai',
            'gdrive_link' => 'https://drive.google.com/drive/folders/fallback-pdf',
            'github_link' => 'https://github.com/project-monitoring/fallback-pdf',
        ]);

        $controller = app(ProjectController::class);
        $method = new ReflectionMethod($controller, 'nativePdf');
        $method->setAccessible(true);
        $projects = Project::query()->get();
        $summary = [
            'total' => 1,
            'completed' => 1,
            'in_progress' => 0,
            'pending' => 0,
        ];
        $pdf = $method->invoke($controller, $projects, $summary, now());

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
        $this->assertStringContainsString('/Subtype /Link', $pdf);
        $this->assertStringContainsString('FALLBACK PDF PROJECT', $pdf);
    }

    public function test_mpdf_renders_project_data_and_drive_link(): void
    {
        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }
        $pdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'tempDir' => $tempDir,
        ]);
        $pdf->WriteHTML(view('exports.projects-pdf', [
            'projects' => collect([
                new Project([
                    'nama_project' => 'mPDF Project',
                    'nama_tim_awal' => 'Tim Alpha',
                    'status' => 'Selesai',
                    'status_detail' => 'Siap dikembangkan',
                    'gdrive_link' => 'https://drive.google.com/drive/folders/mpdf-project',
                    'github_link' => 'https://github.com/project-monitoring/mpdf-project',
                ]),
            ]),
            'summary' => [
                'total' => 1,
                'completed' => 1,
                'in_progress' => 0,
                'pending' => 0,
            ],
            'exportedAt' => now(),
        ])->render());
        $bytes = $pdf->Output('', 'S');

        $this->assertStringStartsWith('%PDF-', $bytes);
        $this->assertGreaterThan(1000, strlen($bytes));
        $this->assertStringContainsString('/URI', $bytes);
    }

    public function test_native_pdf_fallback_uses_distinct_object_ids_for_multiple_pages(): void
    {
        $projects = collect();
        foreach (range(1, 60) as $number) {
            $projects->push(new Project([
                'nama_project' => 'PDF Project '.$number,
                'nama_tim_awal' => 'Tim Alpha',
                'status' => 'Selesai',
                'gdrive_link' => 'https://drive.google.com/drive/folders/project-'.$number,
                'github_link' => 'https://github.com/project-monitoring/project-'.$number,
            ]));
        }

        $controller = app(ProjectController::class);
        $method = new ReflectionMethod($controller, 'nativePdf');
        $method->setAccessible(true);
        $summary = [
            'total' => 60,
            'completed' => 60,
            'in_progress' => 0,
            'pending' => 0,
        ];
        $pdf = $method->invoke($controller, $projects, $summary, now());

        $this->assertStringContainsString('/Kids [43 0 R 45 0 R 47 0 R', $pdf);
        preg_match_all('/\/Annots \[(\d+) 0 R/', $pdf, $annotationStarts);
        $this->assertCount(3, $annotationStarts[1]);
        preg_match('/\/Size ([0-9]+)/', $pdf, $xrefSize);
        $this->assertGreaterThanOrEqual(110, (int) $xrefSize[1]);
    }

    public function test_it_exports_filtered_projects_to_pdf(): void
    {
        Project::create([
            'nama_project' => 'Project Berjalan',
            'nama_tim_awal' => 'Tim Alpha',
            'status' => 'On progres',
            'gdrive_link' => 'https://drive.google.com/drive/folders/project-berjalan',
            'github_link' => 'https://github.com/project-monitoring/project-berjalan',
        ]);

        $this->get(route('projects.export.pdf', ['status' => 'in_progress']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename="Project_Monitoring_'.now()->format('Y-m-d').'.pdf"');

        $html = view('exports.projects-pdf', [
            'projects' => collect([
                Project::where('nama_project', 'Project Berjalan')->firstOrFail(),
            ]),
            'summary' => [
                'total' => 1,
                'completed' => 0,
                'in_progress' => 1,
                'pending' => 0,
            ],
            'exportedAt' => now(),
        ])->render();

        $this->assertStringContainsString('href="https://drive.google.com/drive/folders/project-berjalan"', $html);
        $this->assertStringContainsString('href="https://github.com/project-monitoring/project-berjalan"', $html);
        $this->assertStringContainsString('<th class="link">LINK</th>', $html);
        $this->assertStringContainsString('<td class="link">', $html);
        $this->assertStringContainsString('Google Drive', $html);
        $this->assertStringContainsString('GitHub', $html);
    }
}
