<?php

declare(strict_types=1);

namespace Finishing\Core\Filament\Support;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One public image and what it shows, in each language.
 *
 * The description is kept on the media row itself, as `alt.ar` and `alt.en`,
 * so `ImageData` finds it wherever the image is drawn and it is deleted with
 * the image it describes. Optional: a blank one falls back to the page's name.
 */
final class ImageUpload
{
    /** @param string $whenBlank what the site does without a description, said under the field */
    public static function make(string $name, string $label, string $collection, int $maxSize, string $whenBlank = 'لو فاضي، يُستخدم اسم الصفحة.'): Group
    {
        return Group::make([
            SpatieMediaLibraryFileUpload::make($name)
                ->label($label)
                ->collection($collection)
                ->image()
                ->imageEditor()
                ->maxSize($maxSize),

            LocaleTabs::make(fn (string $locale): array => [
                self::description($collection, $locale, $whenBlank),
            ], "{$name}-alt-locales"),
        ]);
    }

    /** Saved after the upload above it, so it lands on the image just uploaded. */
    private static function description(string $collection, string $locale, string $whenBlank): TextInput
    {
        return TextInput::make("image_alt.{$collection}.{$locale}")
            ->label('وصف الصورة')
            ->maxLength(180)
            ->helperText("اكتب اللي ظاهر في الصورة نفسها، وعدّله لو غيّرت الصورة. {$whenBlank}")
            ->dehydrated(false)
            ->loadStateFromRelationshipsUsing(static function (TextInput $component, HasMedia $record) use ($collection, $locale): void {
                $component->state(self::media($record, $collection)?->getCustomProperty("alt.{$locale}"));
            })
            ->saveRelationshipsUsing(static function (?string $state, HasMedia $record) use ($collection, $locale): void {
                $media = self::media($record, $collection);
                $text = trim((string) $state);

                if ($media === null || $text === (string) $media->getCustomProperty("alt.{$locale}")) {
                    return;
                }

                $text === ''
                    ? $media->forgetCustomProperty("alt.{$locale}")
                    : $media->setCustomProperty("alt.{$locale}", $text);

                $media->save();
            });
    }

    /** Read from the table: the record's loaded relation still holds the image that was just replaced. */
    private static function media(HasMedia $record, string $collection): ?Media
    {
        $media = $record->media()->where('collection_name', $collection)->latest('id')->first();

        return $media instanceof Media ? $media : null;
    }
}
