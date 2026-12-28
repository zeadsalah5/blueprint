<?php

declare(strict_types=1);

use Finishing\Core\Actions\MovePublicImages;
use Illuminate\Database\Migrations\Migration;

/** Images uploaded before the panel was told to use the public disk. */
return new class extends Migration
{
    public function up(): void
    {
        app(MovePublicImages::class)->handle();
    }

    /** Nothing to undo: an image on the public disk works with the older code too. */
    public function down(): void {}
};
