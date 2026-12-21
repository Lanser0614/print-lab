<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Models\DesignDraft;
use App\Models\ProductVariant;
use App\Models\ProductPrintArea;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DesignDraftTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII=';

    private Product $product;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->product = Product::factory()->create();
        $this->variant = ProductVariant::factory()->for($this->product)->create();
        foreach (['front', 'back'] as $side) {
            ProductPrintArea::factory()->for($this->variant)->create(['side' => $side]);
        }
    }

    public function test_guest_cannot_save_draft(): void
    {
        $this->postJson('/api/design-drafts', $this->payload())->assertUnauthorized();
        $this->assertDatabaseCount('design_drafts', 0);
    }

    public function test_user_saves_draft_and_uploaded_images_become_files(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/design-drafts', $this->payload())->assertCreated();

        $draft = DesignDraft::query()->findOrFail($response->json('data.id'));
        $this->assertSame($user->id, $draft->user_id);
        $this->assertSame($this->variant->id, $draft->product_variant_id);

        $front = $draft->sides['front']['layers'];
        $this->assertSame('Hello', $front[0]['text']);
        $this->assertStringStartsWith('/storage/design-drafts/'.$draft->id.'/', $front[1]['src']);
        Storage::disk('public')->assertExists(substr($front[1]['src'], strlen('/storage/')));
        Storage::disk('public')->assertExists($draft->preview_image_path);
        $this->assertSame([], $draft->sides['back']['layers']);
    }

    public function test_update_keeps_existing_files_and_removes_replaced_ones(): void
    {
        $user = User::factory()->create();
        $id = $this->actingAs($user)->postJson('/api/design-drafts', $this->payload())->json('data.id');
        $draft = DesignDraft::query()->findOrFail($id);
        $kept = $draft->sides['front']['layers'][1]['src'];
        $oldPreview = $draft->preview_image_path;

        $payload = $this->payload();
        $payload['sides']['front']['layers'][1]['src'] = $kept;
        $payload['sides']['back']['layers'] = [['id' => '9', 'type' => 'image', 'src' => self::PNG, 'width' => 10, 'height' => 10]];

        $this->actingAs($user)->putJson("/api/design-drafts/{$id}", $payload)->assertOk();

        $draft->refresh();
        $this->assertSame($kept, $draft->sides['front']['layers'][1]['src']);
        Storage::disk('public')->assertExists(substr($kept, strlen('/storage/')));
        Storage::disk('public')->assertMissing($oldPreview);
        $this->assertCount(3, Storage::disk('public')->files($draft->storageDirectory()));
    }

    public function test_foreign_image_sources_are_dropped(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $otherId = $this->actingAs($other)->postJson('/api/design-drafts', $this->payload())->json('data.id');
        $otherSrc = DesignDraft::query()->findOrFail($otherId)->sides['front']['layers'][1]['src'];

        $payload = $this->payload();
        $payload['sides']['front']['layers'][1]['src'] = $otherSrc;
        $payload['sides']['front']['layers'][] = ['id' => '3', 'type' => 'image', 'src' => 'https://evil.example/x.png'];

        $id = $this->actingAs($user)->postJson('/api/design-drafts', $payload)->assertCreated()->json('data.id');

        $layers = DesignDraft::query()->findOrFail($id)->sides['front']['layers'];
        $this->assertCount(1, $layers);
        $this->assertSame('text', $layers[0]['type']);
    }

    public function test_user_cannot_touch_another_users_draft(): void
    {
        $owner = User::factory()->create();
        $id = $this->actingAs($owner)->postJson('/api/design-drafts', $this->payload())->json('data.id');
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->putJson("/api/design-drafts/{$id}", $this->payload())->assertNotFound();
        $this->actingAs($intruder)->deleteJson("/api/design-drafts/{$id}")->assertNotFound();
        $this->assertDatabaseHas('design_drafts', ['id' => $id]);
    }

    public function test_owner_deletes_draft_with_its_files(): void
    {
        $user = User::factory()->create();
        $id = $this->actingAs($user)->postJson('/api/design-drafts', $this->payload())->json('data.id');

        $this->actingAs($user)->deleteJson("/api/design-drafts/{$id}")->assertNoContent();

        $this->assertDatabaseMissing('design_drafts', ['id' => $id]);
        $this->assertSame([], Storage::disk('public')->allFiles("design-drafts/{$id}"));
    }

    public function test_empty_draft_and_wrong_variant_are_rejected(): void
    {
        $user = User::factory()->create();
        $payload = $this->payload();
        $payload['sides'] = ['front' => ['layers' => []]];
        $this->actingAs($user)->postJson('/api/design-drafts', $payload)->assertUnprocessable();

        $otherVariant = ProductVariant::factory()->create();
        $payload = $this->payload();
        $payload['variant_id'] = $otherVariant->id;
        $this->actingAs($user)->postJson('/api/design-drafts', $payload)->assertJsonValidationErrors('variant_id');
    }

    public function test_draft_limit_per_user(): void
    {
        $user = User::factory()->create();
        DesignDraft::query()->insert(array_fill(0, DesignDraft::MAX_PER_USER, [
            'user_id' => $user->id,
            'product_id' => $this->product->id,
            'sides' => '{}',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $this->actingAs($user)->postJson('/api/design-drafts', $this->payload())->assertUnprocessable();
    }

    public function test_constructor_opens_only_own_draft(): void
    {
        $user = User::factory()->create();
        $id = $this->actingAs($user)->postJson('/api/design-drafts', $this->payload())->json('data.id');

        $this->actingAs($user)
            ->get(route('constructor.v2', ['locale' => 'ru', 'product' => $this->product, 'draft' => $id]))
            ->assertOk()
            ->assertViewHas('draft', fn (?DesignDraft $draft): bool => $draft?->id === $id);

        $this->actingAs(User::factory()->create())
            ->get(route('constructor.v2', ['locale' => 'ru', 'product' => $this->product, 'draft' => $id]))
            ->assertOk()
            ->assertViewHas('draft', null);
    }

    public function test_account_lists_drafts(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/design-drafts', $this->payload());

        $this->actingAs($user)
            ->get(route('account.index', ['locale' => 'ru']))
            ->assertOk()
            ->assertSee(__('site.drafts_title'))
            ->assertSee('draft=', false);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'product_id' => $this->product->id,
            'variant_id' => $this->variant->id,
            'sides' => [
                'front' => [
                    'canvasSize' => 600,
                    'layers' => [
                        ['id' => '1', 'type' => 'text', 'text' => 'Hello', 'fontFamily' => 'Syne', 'fontSize' => 48, 'color' => '#111111', 'x' => 300, 'y' => 300, 'rotation' => 0, 'scale' => 1, 'opacity' => 1, 'bold' => true],
                        ['id' => '2', 'type' => 'image', 'src' => self::PNG, 'originalFileName' => 'cat.png', 'x' => 280, 'y' => 260, 'width' => 120, 'height' => 120, 'rotation' => 0, 'scale' => 1, 'opacity' => 1],
                    ],
                ],
                'back' => ['canvasSize' => 600, 'layers' => []],
            ],
            'preview_image' => self::PNG,
        ];
    }
}
