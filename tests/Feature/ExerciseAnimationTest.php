<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Support\Training\ExerciseAnimation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * 3D-Übungsanimationen (three.js): Daten aus config/exercise_animations.php, SVG-Grafik als Fallback.
 */
class ExerciseAnimationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_bird_dog_page_has_animation_with_svg_fallback(): void
    {
        $exercise = Exercise::factory()->create(['name' => 'Bird Dog', 'slug' => 'bird-dog']);

        $this->get(route('exercises.show', $exercise))
            ->assertOk()
            ->assertSee('data-exercise-animation=', false)
            ->assertSee('data-animation-stage hidden', false)
            ->assertSee('js/exercise-animation.js?v=', false)
            ->assertSee('data-animation-fallback', false)
            ->assertSee('aria-label="Bird Dog, Start"', false)
            ->assertSee('Animation anhalten');
    }

    public function test_exercises_without_animation_data_only_show_the_svg(): void
    {
        config(['exercise_animations.dead-bug' => null]);
        $exercise = Exercise::factory()->create(['name' => 'Dead Bug', 'slug' => 'dead-bug']);

        $this->get(route('exercises.show', $exercise))
            ->assertOk()
            ->assertSee('aria-label="Dead Bug, Start"', false)
            ->assertDontSee('data-exercise-animation', false)
            ->assertDontSee('exercise-animation.js', false);
    }

    public function test_every_catalog_exercise_has_a_valid_animation(): void
    {
        $catalog = collect(json_decode(file_get_contents(database_path('data/exercises/ganzkoerper.json')), true)['uebungen'])
            ->map(fn (array $exercise) => Str::slug($exercise['name'], language: 'de'));

        $this->assertEqualsCanonicalizing($catalog->all(), array_keys(config('exercise_animations')), 'Jede Übung braucht genau eine Animation');
        foreach (config('exercise_animations') as $slug => $definition) {
            $this->assertContains($slug, $catalog, "Animation „{$slug}“ gehört zu keiner Übung im Katalog");
            $this->assertSame([], ExerciseAnimation::problems($definition), "Animation „{$slug}“ ist fehlerhaft");
            $this->assertNotNull(ExerciseAnimation::forSlug($slug));
        }
    }

    public function test_poses_inherit_joints_from_extended_pose(): void
    {
        $animation = ExerciseAnimation::forSlug('bird-dog');

        $reach = $animation['poses']['reach-right'];
        $this->assertArrayNotHasKey('extends', $reach);
        $this->assertSame([0, 0, 165], $reach['shoulder_r']);
        $this->assertSame([0, 0, -90], $reach['knee_r'], 'nicht überschrieben → aus dem Vierfüßlerstand');
        $this->assertSame(['pose' => 'quadruped', 'move' => 1.0, 'hold' => 0.6, 'label' => 'Vierfüßlerstand'], $animation['timeline'][0]);
    }

    public function test_faulty_definitions_are_reported_and_not_delivered(): void
    {
        config(['exercise_animations.kaputt' => [
            'scene' => 'trampolin',
            'poses' => [
                'a' => ['extends' => 'b', 'ellbogen' => [0, 0, 1]],
                'b' => ['extends' => 'a', 'knee_l' => [0, 90]],
            ],
            'timeline' => [['gibt-es-nicht', 1, 1]],
        ]]);

        $problems = ExerciseAnimation::problems(config('exercise_animations.kaputt'));

        $this->assertCount(6, $problems, implode("\n", $problems));
        $this->assertNull(ExerciseAnimation::forSlug('kaputt'));
        $this->assertNull(ExerciseAnimation::forSlug('gibt-es-nicht'));
    }

    public function test_joint_list_matches_the_javascript_renderer(): void
    {
        $script = file_get_contents(public_path('js/exercise-animation.js'));
        preg_match('/const JOINTS = \[(.*?)\];/s', $script, $match);
        preg_match_all("/'([a-z_]+)'/", $match[1] ?? '', $joints);

        $this->assertSame(ExerciseAnimation::JOINTS, $joints[1]);
        $this->assertFileExists(public_path('vendor/three/three.module.js'));
        $this->assertFileExists(public_path('vendor/three/three.core.js'));
        $this->assertFileExists(public_path('vendor/three/LICENSE'));
    }
}
