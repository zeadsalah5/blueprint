<?php

declare(strict_types=1);

use Finishing\Core\Actions\MeasureImage;
use Illuminate\Database\Migrations\Migration;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

return new class extends Migration
{
    public function up(): void
    {
        Media::query()->orderBy('id')->each(static function (Media $media): void {
            app(MeasureImage::class)->handle($media);
        });
    }

    public function down(): void
    {
        // The size is a fact about the file; there is nothing to undo.
    }
};
