<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    private const LEGACY_FRONT = 'images/Mug/front.jpg';

    private const LEGACY_BACK = 'images/Mug/back.jpeg';

    /**
     * The seeder pointed the white mug at storage files that were never shipped,
     * so its editor had no product image. Switch to the mockups bundled in
     * public/mockups, unless someone has since uploaded the original files.
     */
    public function up(): void
    {
        if (Storage::disk('public')->exists(self::LEGACY_FRONT)) {
            return;
        }

        DB::table('product_variants')
            ->where('mockup_front_path', self::LEGACY_FRONT)
            ->update([
                'mockup_front_path' => '/mockups/mugs/white-front.png',
                'mockup_back_path' => '/mockups/mugs/white-back.png',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('product_variants')
            ->where('mockup_front_path', '/mockups/mugs/white-front.png')
            ->update([
                'mockup_front_path' => self::LEGACY_FRONT,
                'mockup_back_path' => self::LEGACY_BACK,
                'updated_at' => now(),
            ]);
    }
};
