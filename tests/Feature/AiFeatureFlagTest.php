<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductPrintArea;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AiFeatureFlagTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('printlab.ai_enabled', false);

        $this->product = Product::factory()->create();
        $variant = ProductVariant::factory()->for($this->product)->create();
        ProductPrintArea::factory()->for($variant)->create(['side' => 'front']);
    }

    public function test_ai_studio_and_generation_api_are_unavailable_when_disabled(): void
    {
        $this->get(route('ai-studio.show', ['locale' => 'ru', 'product' => $this->product]))->assertNotFound();
        $this->postJson('/api/generated-prints', ['prompt' => 'cat'])->assertNotFound();
    }

    public function test_editor_hides_ai_entry_points_when_disabled(): void
    {
        $html = $this->get(route('constructor.v2', ['locale' => 'ru', 'product' => $this->product]))
            ->assertOk()
            ->assertDontSee('class="btn btn-ghost ai-studio-link"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/id="desktopAiPrintMount"\s+style="display:none"/', $html);
        $this->assertMatchesRegularExpression('/id="mTabAi"[^>]*style="display:none"/', $html);
    }

    public function test_product_page_hides_ai_button_when_disabled(): void
    {
        $this->get(route('products.show', ['locale' => 'ru', 'product' => $this->product]))
            ->assertOk()
            ->assertDontSee('id="ctaAiStudio"', false);
    }
}
