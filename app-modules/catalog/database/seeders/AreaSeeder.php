<?php

declare(strict_types=1);

namespace Finishing\Catalog\Database\Seeders;

use Finishing\Catalog\Enums\AreaLevel;
use Finishing\Catalog\Models\Area;
use Illuminate\Database\Seeder;

/**
 * The areas tree: 3 governorates and 22 cities and districts beneath them
 * (ADR 29), every node seeded `is_active = false`.
 *
 * Why inactive: the company switches on only the coverage it can really
 * deliver. An active area means a public landing page and a promise to show
 * up there, so the default has to be "no".
 *
 * Why this shape: grouping follows how customers search, not administrative
 * accuracy (ADR 17). There is no "المدن الجديدة" node because it is not a
 * governorate; العبور is really in القليوبية and the العاصمة الإدارية has its
 * own authority, yet both sit under القاهرة because that is where people look
 * for them. الساحل الشمالي is the one exception that could not be bent: it is
 * in مطروح, three hours away, so forcing it under القاهرة would have made the
 * tree lie about geography.
 *
 * Re-running is safe and non-destructive: a node is matched on its slug and
 * its `is_active` flag is never touched again, so seeding after launch cannot
 * switch off coverage the company turned on.
 */
class AreaSeeder extends Seeder
{
    /**
     * Governorate => its cities => their districts. The order here is the
     * `sort` order in the admin and on the public site.
     *
     * @var array<int, array{slug: string, ar: string, en: string, children: array<int, array{slug: string, ar: string, en: string, children?: array<int, array{slug: string, ar: string, en: string}>}>}>
     */
    private const array TREE = [
        [
            'slug' => 'cairo',
            'ar' => 'القاهرة',
            'en' => 'Cairo',
            'children' => [
                ['slug' => 'nasr-city', 'ar' => 'مدينة نصر', 'en' => 'Nasr City'],
                ['slug' => 'heliopolis', 'ar' => 'مصر الجديدة', 'en' => 'Heliopolis'],
                ['slug' => 'maadi', 'ar' => 'المعادي', 'en' => 'Maadi'],
                [
                    'slug' => 'new-cairo',
                    'ar' => 'القاهرة الجديدة',
                    'en' => 'New Cairo',
                    'children' => [
                        ['slug' => 'fifth-settlement', 'ar' => 'التجمع الخامس', 'en' => 'Fifth Settlement'],
                        ['slug' => 'madinaty', 'ar' => 'مدينتي', 'en' => 'Madinaty'],
                        ['slug' => 'rehab', 'ar' => 'الرحاب', 'en' => 'Al Rehab'],
                    ],
                ],
                ['slug' => 'shorouk', 'ar' => 'الشروق', 'en' => 'El Shorouk'],
                ['slug' => 'obour', 'ar' => 'العبور', 'en' => 'El Obour'],
                ['slug' => 'new-capital', 'ar' => 'العاصمة الإدارية', 'en' => 'New Administrative Capital'],
                ['slug' => 'mostakbal-city', 'ar' => 'المستقبل سيتي', 'en' => 'Mostakbal City'],
                ['slug' => 'badr-city', 'ar' => 'بدر', 'en' => 'Badr City'],
                ['slug' => 'mokattam', 'ar' => 'المقطم', 'en' => 'Mokattam'],
            ],
        ],
        [
            'slug' => 'giza',
            'ar' => 'الجيزة',
            'en' => 'Giza',
            'children' => [
                ['slug' => 'dokki', 'ar' => 'الدقي', 'en' => 'Dokki'],
                ['slug' => 'mohandessin', 'ar' => 'المهندسين', 'en' => 'Mohandessin'],
                ['slug' => 'sheikh-zayed', 'ar' => 'الشيخ زايد', 'en' => 'Sheikh Zayed'],
                ['slug' => '6th-october', 'ar' => '6 أكتوبر', 'en' => '6th of October'],
                ['slug' => 'haram', 'ar' => 'الهرم', 'en' => 'Haram'],
                ['slug' => 'hadayek-el-ahram', 'ar' => 'حدائق الأهرام', 'en' => 'Hadayek El Ahram'],
                ['slug' => 'agouza', 'ar' => 'العجوزة', 'en' => 'Agouza'],
                ['slug' => 'faisal', 'ar' => 'فيصل', 'en' => 'Faisal'],
            ],
        ],
        [
            'slug' => 'matrouh',
            'ar' => 'مطروح',
            'en' => 'Matrouh',
            'children' => [
                ['slug' => 'north-coast', 'ar' => 'الساحل الشمالي', 'en' => 'North Coast'],
            ],
        ],
    ];

    public function run(): void
    {
        foreach (self::TREE as $governorateSort => $governorate) {
            $governorateNode = $this->upsert(
                $governorate,
                AreaLevel::Governorate,
                null,
                $governorateSort,
            );

            foreach ($governorate['children'] as $citySort => $city) {
                $cityNode = $this->upsert($city, AreaLevel::City, $governorateNode->id, $citySort);

                foreach ($city['children'] ?? [] as $districtSort => $district) {
                    $this->upsert($district, AreaLevel::District, $cityNode->id, $districtSort);
                }
            }
        }
    }

    /**
     * @param  array{slug: string, ar: string, en: string, children?: array<int, mixed>}  $node
     */
    private function upsert(array $node, AreaLevel $level, ?int $parentId, int $sort): Area
    {
        $area = Area::query()->firstOrNew(['slug' => $node['slug']]);

        $area->name = ['ar' => $node['ar'], 'en' => $node['en']];
        $area->level = $level;
        $area->parent_id = $parentId;
        $area->sort = $sort;

        // Only ever set on first insert. Never reset: the company may have
        // activated this area since the last deploy.
        if (! $area->exists) {
            $area->is_active = false;
        }

        $area->save();

        return $area;
    }
}
