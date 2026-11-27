<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\Recipe;
use App\Models\User;
use App\Support\RecipeShareText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fork: Lebensmittel-Zuordnungen reisen im geteilten Rezepttext mit (Abschnitt „Nährwerte (BLS 4.0)“).
 */
class RecipeShareNutritionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function mappedRecipe(): Recipe
    {
        $spaetzle = Food::factory()->create(['bls_code' => 'E461100', 'name' => 'Spätzle, gekocht', 'kcal' => 150, 'protein' => 5, 'fat' => 2, 'carbs' => 28]);
        $kaese = Food::factory()->create(['bls_code' => 'M400000', 'name' => 'Bergkäse (45 % F. i. Tr.)', 'kcal' => 400, 'protein' => 28, 'fat' => 32, 'carbs' => 0]);

        $recipe = Recipe::factory()->create(['title' => 'Käsespätzle', 'servings' => 2, 'calories' => null, 'protein' => null]);
        $recipe->ingredients()->createMany([
            ['position' => 1, 'amount' => '500', 'unit' => 'g', 'name' => 'Spätzle', 'food_id' => $spaetzle->id],
            ['position' => 2, 'amount' => '1', 'unit' => 'Stück', 'name' => 'Bergkäse', 'food_id' => $kaese->id, 'grams' => 200],
            ['position' => 3, 'amount' => null, 'unit' => null, 'name' => 'Salz'],
        ]);
        $recipe->steps()->create(['position' => 1, 'body' => 'Alles schichten.']);

        return $recipe->fresh();
    }

    public function test_shared_text_lists_food_mappings_last(): void
    {
        $text = RecipeShareText::make($this->mappedRecipe());

        // (500 g × 150 + 200 g × 400) / 2 Portionen = 775 kcal; Eiweiß (25 + 56) / 2 = 40,5 → 41
        $this->assertStringContainsString('· 775 kcal · 41 g Protein', $text);
        $this->assertStringEndsWith(<<<'TEXT'

            Nährwerte (BLS 4.0):
            Pro Portion ca. 775 kcal · 41 g Eiweiß · 37 g Fett · 70 g Kohlenhydrate
            • Spätzle → Spätzle, gekocht (BLS E461100)
            • Bergkäse → Bergkäse (45 % F. i. Tr.) (BLS M400000, 200 g)
            TEXT, $text);
    }

    public function test_hand_values_win_in_the_facts_line(): void
    {
        $recipe = $this->mappedRecipe();
        $recipe->update(['calories' => 600, 'protein' => 30]);

        $this->assertStringContainsString('600 kcal · 30 g Protein', RecipeShareText::make($recipe->fresh()));
    }

    public function test_without_mappings_there_is_no_nutrition_section(): void
    {
        $recipe = Recipe::factory()->complete()->create();

        $this->assertStringNotContainsString('Nährwerte (BLS 4.0)', RecipeShareText::make($recipe));
    }

    public function test_parsing_restores_mappings_and_skips_unknown_codes(): void
    {
        $text = RecipeShareText::make($this->mappedRecipe())."\n• Salz → Speisesalz (BLS X999999)\n\nLiebe Grüße";

        $data = RecipeShareText::parse($text);

        $this->assertSame(
            ['bls_code' => 'E461100', 'grams' => null, 'food_name' => 'Spätzle, gekocht'],
            array_intersect_key($data['ingredients'][0], array_flip(['bls_code', 'grams', 'food_name'])),
        );
        $this->assertSame('M400000', $data['ingredients'][1]['bls_code']);
        $this->assertSame(200.0, $data['ingredients'][1]['grams']);
        $this->assertArrayNotHasKey('bls_code', $data['ingredients'][2]);
        $this->assertSame(775, $data['calories']);
    }

    public function test_nutrition_section_does_not_change_the_rest_of_the_recipe(): void
    {
        // So sieht das Original-Rezeptbuch den Text: ohne den Abschnitt, den es nicht kennt.
        $text = RecipeShareText::make($this->mappedRecipe());
        $withoutSection = trim(strstr($text, 'Nährwerte (BLS 4.0):', true));

        $strip = fn (array $data) => [
            ...$data,
            'ingredients' => array_map(fn ($row) => array_diff_key($row, array_flip(['bls_code', 'grams', 'food_name'])), $data['ingredients']),
        ];

        $this->assertSame(RecipeShareText::parse($withoutSection), $strip(RecipeShareText::parse($text)));
    }

    public function test_imported_recipe_keeps_its_food_mappings(): void
    {
        $user = User::factory()->create();
        $text = RecipeShareText::make($this->mappedRecipe());

        $this->actingAs($user)->post(route('recipes.import.store'), ['url' => $text])
            ->assertRedirect(route('recipes.create'));

        $rows = session()->getOldInput('ingredients');
        $this->assertSame('Spätzle, gekocht', $rows[0]['food_name']);

        $this->get(route('recipes.create'))->assertOk()->assertViewHas('recipe');

        $this->post(route('recipes.store'), [
            'title' => 'Käsespätzle von Oma',
            'servings' => 2,
            'ingredients' => $rows,
            'steps' => [['body' => 'Alles schichten.']],
        ])->assertRedirect();

        $copy = Recipe::with('ingredients.food')->where('title', 'Käsespätzle von Oma')->sole();
        $this->assertSame('E461100', $copy->ingredients[0]->food->bls_code);
        $this->assertNull($copy->ingredients[0]->grams);
        $this->assertSame('M400000', $copy->ingredients[1]->food->bls_code);
        $this->assertSame(200.0, $copy->ingredients[1]->grams);
        $this->assertNull($copy->ingredients[2]->food_id);
        $this->assertSame(775, $copy->nutrition()->perServing()->rounded()['kcal']);
    }

    public function test_unknown_bls_code_in_form_is_ignored(): void
    {
        $this->actingAs(User::factory()->create())->post(route('recipes.store'), [
            'title' => 'Test',
            'ingredients' => [['amount' => '1', 'unit' => '', 'name' => 'Ei', 'bls_code' => 'X000000', 'grams' => '60']],
            'steps' => [['body' => 'Kochen.']],
        ])->assertRedirect();

        $ingredient = Recipe::with('ingredients')->where('title', 'Test')->sole()->ingredients[0];
        $this->assertNull($ingredient->food_id);
        $this->assertNull($ingredient->grams);
    }
}
