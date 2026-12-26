<?php

declare(strict_types=1);

namespace Finishing\Core\Filament\Support;

use Filament\Tables\Columns\TextColumn;
use Spatie\MediaLibrary\HasMedia;

/** Marks the records whose public page still draws a frame instead of a photo. Load `media` with the table. */
final class PhotoColumn
{
    public static function make(string $collection): TextColumn
    {
        return TextColumn::make('photo')
            ->label('الصورة')
            ->badge()
            ->color('warning')
            ->state(static fn (HasMedia $record): ?string => $record->getMedia($collection)->isEmpty() ? 'صورة مؤقتة' : null);
    }
}
