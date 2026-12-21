<?php

namespace App\Services\Drafts;

use App\Models\DesignDraft;
use App\Support\DataUrlImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Saves editor state for both sides. Uploaded images arrive as data URLs and are
 * moved to files, so the JSON stays small and reopening a draft loads by URL.
 */
final class DesignDraftWriter
{
    public const SIDES = ['front', 'back'];

    private const MAX_IMAGE_BYTES = 12 * 1024 * 1024;

    private const MAX_TOTAL_BYTES = 40 * 1024 * 1024;

    private const STRING_KEYS = ['id' => 64, 'type' => 16, 'name' => 120, 'blend' => 32, 'text' => 2000,
        'fontFamily' => 80, 'color' => 32, 'originalFileName' => 255, 'generatedImageUrl' => 2048];

    private const NUMBER_KEYS = ['x', 'y', 'rotation', 'scale', 'opacity', 'fontSize', 'width', 'height', 'radius'];

    private int $storedBytes = 0;

    /** @var list<string> */
    private array $writtenPaths = [];

    /**
     * @param  array{product_id: int, variant_id: ?int, title: ?string, sides: array<string, mixed>, preview_image: ?string}  $data
     */
    public function save(?DesignDraft $draft, int $userId, array $data): DesignDraft
    {
        $this->storedBytes = 0;
        $this->writtenPaths = [];

        try {
            return DB::transaction(function () use ($draft, $userId, $data): DesignDraft {
                $draft ??= new DesignDraft(['user_id' => $userId]);
                $draft->fill([
                    'product_id' => $data['product_id'],
                    'product_variant_id' => $data['variant_id'],
                    'title' => $data['title'] ?? $draft->title,
                ]);
                $draft->sides ??= [];
                $draft->save();

                $sides = [];
                foreach (self::SIDES as $side) {
                    $raw = $data['sides'][$side] ?? null;
                    $sides[$side] = [
                        'canvasSize' => is_numeric($raw['canvasSize'] ?? null) ? (float) $raw['canvasSize'] : null,
                        'layers' => $this->layers($draft, $raw['layers'] ?? []),
                    ];
                }

                $draft->sides = $sides;
                $oldPreview = $draft->preview_image_path;
                if (! empty($data['preview_image'])) {
                    $draft->preview_image_path = $this->storeImage($draft, $data['preview_image'], 'preview_image', 'preview-');
                }
                $draft->save();

                $this->deleteUnreferencedFiles($draft);
                if ($oldPreview && $oldPreview !== $draft->preview_image_path) {
                    Storage::disk('public')->delete($oldPreview);
                }

                return $draft;
            });
        } catch (\Throwable $exception) {
            // A failed save must not leave orphaned uploads behind.
            Storage::disk('public')->delete($this->writtenPaths);

            throw $exception;
        }
    }

    public function delete(DesignDraft $draft): void
    {
        $directory = $draft->storageDirectory();
        $draft->delete();
        Storage::disk('public')->deleteDirectory($directory);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function layers(DesignDraft $draft, mixed $layers): array
    {
        if (! is_array($layers)) {
            return [];
        }

        $clean = [];
        foreach (array_values($layers) as $index => $layer) {
            if (! is_array($layer) || ! is_string($layer['type'] ?? null)) {
                continue;
            }

            $item = [];
            foreach (self::STRING_KEYS as $key => $max) {
                if (is_scalar($layer[$key] ?? null)) {
                    $item[$key] = mb_substr((string) $layer[$key], 0, $max);
                }
            }
            foreach (self::NUMBER_KEYS as $key) {
                if (is_numeric($layer[$key] ?? null)) {
                    $item[$key] = (float) $layer[$key];
                }
            }
            if (array_key_exists('bold', $layer)) {
                $item['bold'] = (bool) $layer['bold'];
            }
            if (is_scalar($layer['generatedPrintId'] ?? null)) {
                $item['generatedPrintId'] = (string) $layer['generatedPrintId'];
            }

            if ($item['type'] === 'image') {
                $item['src'] = $this->imageSource($draft, $layer['src'] ?? null, "sides.layers.$index.src");
                if ($item['src'] === '') {
                    continue;
                }
            }

            $clean[] = $item;
        }

        return $clean;
    }

    private function imageSource(DesignDraft $draft, mixed $src, string $field): string
    {
        if (! is_string($src) || $src === '') {
            return '';
        }

        if (str_starts_with($src, 'data:')) {
            return $this->publicPath($this->storeImage($draft, $src, $field));
        }

        // Files saved earlier for this same draft are kept as they are.
        $own = '/storage/'.$draft->storageDirectory().'/';
        $path = parse_url($src, PHP_URL_PATH);
        if (is_string($path) && str_starts_with($path, $own) && ! str_contains($path, '..')
            && Storage::disk('public')->exists(substr($path, strlen('/storage/')))) {
            return $path;
        }

        // Anything else (foreign hosts, other users' files) is dropped.
        return '';
    }

    private function storeImage(DesignDraft $draft, string $dataUrl, string $field, string $prefix = ''): string
    {
        $image = DataUrlImage::parse($dataUrl, $field);
        $bytes = strlen($image->binary);

        if ($bytes > self::MAX_IMAGE_BYTES || $this->storedBytes + $bytes > self::MAX_TOTAL_BYTES) {
            throw ValidationException::withMessages([$field => __('site.drafts_too_large')]);
        }

        $this->storedBytes += $bytes;
        $path = sprintf('%s/%s%s.%s', $draft->storageDirectory(), $prefix, (string) str()->uuid(), $image->extension);
        Storage::disk('public')->put($path, $image->binary);
        $this->writtenPaths[] = $path;

        return $path;
    }

    private function publicPath(string $path): string
    {
        return '/storage/'.$path;
    }

    private function deleteUnreferencedFiles(DesignDraft $draft): void
    {
        $keep = [$draft->preview_image_path];
        foreach ($draft->sides as $side) {
            foreach ($side['layers'] ?? [] as $layer) {
                if (($layer['type'] ?? null) === 'image') {
                    $keep[] = substr((string) $layer['src'], strlen('/storage/'));
                }
            }
        }

        $stale = array_diff(Storage::disk('public')->files($draft->storageDirectory()), array_filter($keep));
        Storage::disk('public')->delete(array_values($stale));
    }
}
