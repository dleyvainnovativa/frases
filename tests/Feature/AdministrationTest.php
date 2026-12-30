<?php

namespace Tests\Feature;

use App\Models\PhilosophicalPerspective;
use App\Models\User;
use Database\Seeders\PhilosophicalPerspectiveSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_reach_these_pages(): void
    {
        $this->seed(PhilosophicalPerspectiveSeeder::class);
        $perspective = PhilosophicalPerspective::first();
        $pages = ['/admin/uso-de-ia', '/admin/perspectivas', '/admin/perspectivas/crear', "/admin/perspectivas/$perspective->id/editar"];

        $this->actingAs(User::factory()->administrator()->create());
        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }

        $this->actingAs(User::factory()->create());
        foreach ($pages as $page) {
            $this->get($page)->assertForbidden();
        }
        $this->put("/admin/perspectivas/$perspective->id")->assertForbidden();
    }

    public function test_a_perspective_gets_a_new_version_only_when_the_ai_reads_something_new(): void
    {
        $this->actingAs(User::factory()->administrator()->create());
        $data = ['name' => 'Visión fenomenológica', 'description' => 'D', 'ai_instructions' => 'I', 'objectives' => "Uno\n\n Dos ", 'recommended_sources' => '', 'position' => 10, 'enabled' => 1];
        $this->post('/admin/perspectivas', $data)->assertSessionHasNoErrors();
        $perspective = PhilosophicalPerspective::sole();
        $this->assertSame(['vision-fenomenologica', ['Uno', 'Dos'], [], 1], [$perspective->slug, $perspective->objectives, $perspective->recommended_sources, $perspective->prompt_version]);

        $this->put("/admin/perspectivas/$perspective->id", [...$data, 'description' => 'Otra', 'enabled' => 0]);
        $this->assertSame([1, false], [$perspective->fresh()->prompt_version, $perspective->fresh()->enabled]);
        $this->put("/admin/perspectivas/$perspective->id", [...$data, 'ai_instructions' => 'Nuevas']);
        $this->assertSame(2, $perspective->fresh()->prompt_version);
    }
}
