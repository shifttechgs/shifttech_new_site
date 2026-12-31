<?php

namespace Tests\Feature;

use App\Http\Controllers\WorkController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_project_opens_and_its_images_exist(): void
    {
        $all = WorkController::all();
        $this->assertSame('haveniq', array_key_first($all));
        $this->get('/work')->assertOk()->assertSee('HavenIQ');

        foreach ($all as $slug => $p) {
            $html = $this->get("/work/$slug")->assertOk()->assertSee($p['title'])->getContent();
            preg_match_all('#/redesign/v2/img/work/[\w.-]+\.webp#', $html, $m);
            foreach (array_unique($m[0]) as $img) {
                $this->assertFileExists(public_path($img), "$slug: $img");
            }
        }
    }

    public function test_haveniq_says_it_is_a_simulation_and_keeps_the_home_private(): void
    {
        $this->get('/work/haveniq')->assertOk()->assertSee('The readings are simulated')->assertSee('PropTech, IoT & Smart Homes')
            ->assertDontSee('"name":"A private homeowner"', false);
    }

    public function test_haveniq_is_on_the_home_page_and_in_the_spiral(): void
    {
        $html = $this->get('/')->assertOk()->assertSee('data-track="work_haveniq"', false)
            ->assertSee('cyl/haveniq.webp', false)->assertSee('cyl/haveniq-side.webp', false)->getContent();

        // the latest project leads the proof section
        preg_match('#data-track="work_(?!all)([\w-]+)"#', $html, $first);
        $this->assertSame('haveniq', $first[1]);

        preg_match_all('#/redesign/v2/img/(?:cyl|work)/[\w.-]+\.webp#', $html, $m);
        foreach (array_unique($m[0]) as $img) {
            $this->assertFileExists(public_path($img));
        }
    }
}
