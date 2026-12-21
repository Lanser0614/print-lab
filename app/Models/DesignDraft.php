<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DesignDraft extends Model
{
    /** Keeps storage bounded: a draft can hold large uploaded photos. */
    public const MAX_PER_USER = 30;

    protected $fillable = [
        'user_id',
        'product_id',
        'product_variant_id',
        'title',
        'sides',
        'preview_image_path',
    ];

    protected function casts(): array
    {
        return ['sides' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function storageDirectory(): string
    {
        return 'design-drafts/'.$this->id;
    }

    public function getPreviewUrlAttribute(): ?string
    {
        return $this->preview_image_path ? Storage::disk('public')->url($this->preview_image_path) : null;
    }

    public function displayTitle(): string
    {
        return $this->title ?: ($this->product?->localizedName() ?? __('site.drafts_untitled'));
    }

    /**
     * Route parameters that reopen this draft in the editor.
     *
     * @return array<string, mixed>
     */
    public function editorParameters(): array
    {
        $side = collect(['front', 'back'])->first(
            fn (string $side): bool => ! empty($this->sides[$side]['layers'] ?? []),
        ) ?? 'front';

        return array_filter([
            'product' => $this->product,
            'variant' => $this->product_variant_id,
            'side' => $side,
            'draft' => $this->id,
        ], fn ($value) => $value !== null);
    }
}
