<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            $this->get('/?search=' . $search)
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

    public function test_new_projects_can_only_use_the_two_project_statuses(): void
    {
        $this->post(route('projects.store'), [
            'nama_project' => 'Project Baru',
            'nama_tim_awal' => 'Tim Alpha',
            'status' => 'Selesai',
            'status_detail' => 'Menunggu implementasi lanjutan',
        ])->assertRedirect(route('projects.index'));

        $project = Project::where('nama_project', 'Project Baru')->firstOrFail();

        $this->assertDatabaseHas('projects', [
            'nama_project' => 'Project Baru',
            'status' => 'Selesai',
            'status_detail' => 'Menunggu implementasi lanjutan',
        ]);

        $this->get(route('projects.edit', $project))
            ->assertOk()
            ->assertSee('Menunggu implementasi lanjutan');

        $this->put(route('projects.update', $project), [
            'nama_project' => 'Project Baru',
            'nama_tim_awal' => 'Tim Alpha',
            'status' => 'Selesai',
            'status_detail' => 'Siap dikembangkan',
        ])->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status_detail' => 'Siap dikembangkan',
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
}
