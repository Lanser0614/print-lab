<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Models\OrderRequest;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_cannot_open_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_flagged_admin_can_open_admin_panel(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_command_creates_admin_with_password_from_prompt(): void
    {
        $this->artisan('printlab:admin', ['email' => 'Owner@PrintLab.uz', '--name' => 'Owner'])
            ->expectsQuestion('Password (at least 12 characters)', 'correct-horse-battery')
            ->expectsQuestion('Repeat password', 'correct-horse-battery')
            ->assertSuccessful();

        $user = User::query()->where('email', 'owner@printlab.uz')->firstOrFail();
        $this->assertTrue($user->is_admin);
        $this->assertTrue(Hash::check('correct-horse-battery', $user->password));
    }

    public function test_command_rejects_short_password_and_can_revoke(): void
    {
        $this->artisan('printlab:admin', ['email' => 'owner@printlab.uz'])
            ->expectsQuestion('Password (at least 12 characters)', 'short')
            ->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'owner@printlab.uz']);

        $user = User::factory()->create(['email' => 'owner@printlab.uz']);
        $user->forceFill(['is_admin' => true])->save();
        $this->artisan('printlab:admin', ['email' => 'owner@printlab.uz', '--revoke' => true])->assertSuccessful();
        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_design_downloads_require_admin(): void
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->for($product)->create();
        $item = OrderRequest::factory()->create()->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name_snapshot' => 'T-shirt',
            'product_type_snapshot' => 't-shirt',
            'color_snapshot' => 'white',
            'quantity' => 1,
        ]);
        $design = $item->designs()->create(['side' => 'front', 'canvas_json' => ['layers' => []]]);

        $this->actingAs(User::factory()->create())
            ->get("/admin/downloads/designs/{$design->id}/preview")
            ->assertForbidden();
    }
}
