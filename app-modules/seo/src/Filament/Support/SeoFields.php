<?php

declare(strict_types=1);

namespace Finishing\Seo\Filament\Support;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Finishing\Core\Contracts\HasSeo;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Core\Support\Locales;
use Finishing\Seo\Models\InternalLink;
use Finishing\Seo\Models\KeywordCluster;
use Finishing\Seo\Models\SeoMeta;
use Finishing\Seo\Support\Robots;
use Finishing\Seo\Support\SeoScore;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

/**
 * The SEO tab every public resource gets.
 *
 * Built once here rather than per resource so the fields, the preview and the
 * checklist cannot drift apart between services, areas and whatever phase 05
 * adds. A resource adds one line.
 *
 * Every field is an override and every one is optional: the page already has
 * a correct title, description and canonical without this tab being opened.
 * The section's description says so, because an editor who thinks the fields
 * are required fills them with the same text twice — and two identical titles
 * are worse than one generated one.
 */
final class SeoFields
{
    public static function tab(): Tab
    {
        return Tab::make(__('seo.tab'))
            ->schema([self::section()]);
    }

    public static function section(): Section
    {
        return Section::make(__('seo.tab'))
            // morphOne. Filament writes the row on save, so a record nobody
            // has given SEO to keeps no empty row.
            ->relationship('seo')
            ->description(__('seo.sectionHelp'))
            ->schema([
                LocaleTabs::make(fn (string $locale): array => [
                    TextInput::make("title.{$locale}")
                        ->label(__('seo.field.title'))
                        ->maxLength(120)
                        ->live(onBlur: true)
                        ->helperText(__('seo.field.titleHelp', [
                            'min' => SeoScore::TITLE_MIN,
                            'max' => SeoScore::TITLE_MAX,
                        ])),

                    Textarea::make("description.{$locale}")
                        ->label(__('seo.field.description'))
                        ->rows(3)
                        ->maxLength(300)
                        ->live(onBlur: true)
                        ->helperText(__('seo.field.descriptionHelp', [
                            'min' => SeoScore::DESCRIPTION_MIN,
                            'max' => SeoScore::DESCRIPTION_MAX,
                        ])),
                ], 'seo-locales'),

                View::make('seo::filament.serp-preview')
                    ->columnSpanFull()
                    ->viewData(fn (Get $get): array => [
                        'title' => self::primary($get, 'title'),
                        'description' => self::primary($get, 'description'),
                        'url' => (string) config('app.url'),
                    ]),

                View::make('seo::filament.score')
                    ->columnSpanFull()
                    ->viewData(fn (Get $get, ?Model $record): array => [
                        'score' => SeoScore::for([
                            'title' => self::primary($get, 'title'),
                            'description' => self::primary($get, 'description'),
                            'hasCluster' => $get('keyword_cluster_id') !== null,
                            'imagesWithoutAlt' => self::imagesWithoutAlt($record),
                            'internalLinks' => self::internalLinks($record),
                        ]),
                    ]),

                Select::make('keyword_cluster_id')
                    ->label(__('seo.field.cluster'))
                    ->options(fn (): array => KeywordCluster::query()
                        ->orderBy('locale')
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->preload()
                    ->live()
                    ->helperText(__('seo.field.clusterHelp'))
                    // "One owning URL per cluster" is a unique index on the
                    // column. Validating here turns the database error into a
                    // sentence that names the page already holding it.
                    ->rules([
                        fn (?Model $record): callable => static function (string $attribute, mixed $value, callable $fail) use ($record): void {
                            $owner = self::clusterOwner($value, $record);

                            if ($owner !== null) {
                                $fail((string) __('seo.field.clusterTaken', ['page' => $owner]));
                            }
                        },
                    ]),

                TextInput::make('canonical')
                    ->label(__('seo.field.canonical'))
                    ->url()
                    ->maxLength(255)
                    ->helperText(__('seo.field.canonicalHelp')),

                Select::make('robots')
                    ->label(__('seo.field.robots'))
                    ->options([
                        Robots::INDEX => __('seo.robots.index'),
                        Robots::NOINDEX => __('seo.robots.noindex'),
                    ])
                    ->placeholder(__('seo.robots.auto'))
                    ->helperText(__('seo.field.robotsHelp')),

                SpatieMediaLibraryFileUpload::make('og')
                    ->label(__('seo.field.ogImage'))
                    ->collection(SeoMeta::MEDIA_OG)
                    ->image()
                    ->imageEditor()
                    ->maxSize(3072)
                    ->columnSpanFull()
                    ->helperText(__('seo.field.ogImageHelp')),
            ])
            ->columns(2);
    }

    /**
     * The primary locale's value, which is what the preview and the checklist
     * judge: Arabic is the language the site is written in first.
     */
    private static function primary(Get $get, string $field): string
    {
        $value = $get($field.'.'.LocaleTabs::PRIMARY);

        return is_string($value) ? $value : '';
    }

    /**
     * The page that already owns this cluster, or null when it is free.
     */
    private static function clusterOwner(mixed $clusterId, ?Model $record): ?string
    {
        if (! is_numeric($clusterId)) {
            return null;
        }

        $existing = SeoMeta::query()
            ->with('seoable')
            ->where('keyword_cluster_id', (int) $clusterId)
            ->when(
                $record instanceof SeoMeta && $record->exists,
                static fn ($query) => $query->whereKeyNot($record?->getKey()),
            )
            ->first();

        if ($existing === null) {
            return null;
        }

        $seoable = $existing->seoable;

        return $seoable instanceof HasSeo
            ? $seoable->seoFallbackTitle(Locales::DEFAULT)
            : class_basename($existing->seoable_type);
    }

    /**
     * Images on the record with no alt text.
     *
     * Counted from the media rows rather than from the rendered page: an
     * image with no alt is a decision the editor made at upload time, and
     * this is the form where they can undo it.
     */
    private static function imagesWithoutAlt(?Model $record): int
    {
        $owner = self::owner($record);

        if (! $owner instanceof HasMedia) {
            return 0;
        }

        $missing = 0;

        foreach ($owner->getMedia('*') as $media) {
            $alt = $media->getCustomProperty('alt');

            if (! is_string($alt) || trim($alt) === '') {
                $missing++;
            }
        }

        return $missing;
    }

    private static function internalLinks(?Model $record): int
    {
        $owner = self::owner($record);

        if ($owner === null || ! $owner->exists) {
            return 0;
        }

        return InternalLink::query()
            ->where('source_type', $owner::class)
            ->where('source_id', $owner->getKey())
            ->count();
    }

    /**
     * The record the SEO row belongs to. Inside the relationship section
     * Filament hands over the `SeoMeta`, and the checklist asks about the
     * page, not about the overrides.
     */
    private static function owner(?Model $record): ?Model
    {
        if ($record instanceof SeoMeta) {
            $seoable = $record->seoable;

            return $seoable instanceof Model ? $seoable : null;
        }

        return $record;
    }
}
