<?php

declare(strict_types=1);

namespace Finishing\Catalog\Database\Seeders;

use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Enums\PublishStatus;
use Illuminate\Database\Seeder;

/**
 * Five service categories and the services under them, all in `draft`.
 *
 * The owner approved this list as a starting point to edit, not as finished
 * content, so each row carries a name and a slug and nothing else. No summary,
 * no Builder blocks, no `starting_price` and no image: every one of those would
 * be a claim or a price the company has not made. A draft is invisible to the
 * public site and absent from the sitemap, which is what makes seeding an
 * unfinished catalogue safe.
 *
 * Icons are names from `Finishing\Core\Support\Icons` — the exact glyphs the
 * design boards draw (ADR 34). A name outside that set renders nothing, so
 * `<x-ui.icon>` is the only consumer and this list is checked against it by
 * CatalogSeederTest.
 *
 * Re-running is safe: rows are matched on slug and nothing already published
 * is pushed back to draft.
 */
class ServiceCatalogSeeder extends Seeder
{
    /**
     * @var array<int, array{slug: string, ar: string, en: string, icon: string, services: array<int, array{slug: string, ar: string, en: string}>}>
     */
    private const array CATALOG = [
        [
            'slug' => 'full-finishing',
            'ar' => 'تشطيبات متكاملة',
            'en' => 'Full Finishing',
            'icon' => 'home',
            'services' => [
                ['slug' => 'apartment-finishing', 'ar' => 'تشطيب شقق كامل', 'en' => 'Apartment Finishing'],
                ['slug' => 'villa-finishing', 'ar' => 'تشطيب فيلات', 'en' => 'Villa Finishing'],
                ['slug' => 'office-finishing', 'ar' => 'تشطيب مكاتب وعيادات', 'en' => 'Office and Clinic Finishing'],
            ],
        ],
        [
            'slug' => 'electrical-plumbing',
            'ar' => 'كهرباء وسباكة',
            'en' => 'Electrical and Plumbing',
            'icon' => 'zap',
            'services' => [
                ['slug' => 'electrical-works', 'ar' => 'تمديدات كهرباء', 'en' => 'Electrical Installations'],
                ['slug' => 'plumbing-works', 'ar' => 'تمديدات سباكة', 'en' => 'Plumbing Installations'],
                ['slug' => 'hvac-works', 'ar' => 'أعمال تكييف', 'en' => 'Air Conditioning Works'],
            ],
        ],
        [
            'slug' => 'floors-walls',
            'ar' => 'أرضيات وحوائط',
            'en' => 'Floors and Walls',
            'icon' => 'grid',
            'services' => [
                ['slug' => 'ceramic-porcelain', 'ar' => 'تركيب سيراميك وبورسلين', 'en' => 'Ceramic and Porcelain Fitting'],
                ['slug' => 'marble-granite', 'ar' => 'تركيب رخام وجرانيت', 'en' => 'Marble and Granite Fitting'],
                ['slug' => 'gypsum-board', 'ar' => 'أعمال جبس بورد', 'en' => 'Gypsum Board Works'],
            ],
        ],
        [
            'slug' => 'painting-decor',
            'ar' => 'دهانات وديكور',
            'en' => 'Painting and Decor',
            'icon' => 'brush',
            'services' => [
                ['slug' => 'interior-painting', 'ar' => 'دهانات داخلية', 'en' => 'Interior Painting'],
                ['slug' => 'wallpaper', 'ar' => 'ورق حائط', 'en' => 'Wallpaper'],
                ['slug' => 'decorative-plaster', 'ar' => 'ديكورات جبسية', 'en' => 'Decorative Plaster'],
            ],
        ],
        [
            'slug' => 'carpentry-aluminium',
            'ar' => 'نجارة وألوميتال',
            'en' => 'Carpentry and Aluminium',
            'icon' => 'wrench',
            'services' => [
                ['slug' => 'wooden-doors', 'ar' => 'أبواب وشبابيك خشب', 'en' => 'Wooden Doors and Windows'],
                ['slug' => 'kitchens', 'ar' => 'مطابخ', 'en' => 'Kitchens'],
                ['slug' => 'aluminium-windows', 'ar' => 'شبابيك ألوميتال', 'en' => 'Aluminium Windows'],
            ],
        ],
    ];

    public function run(): void
    {
        foreach (self::CATALOG as $categorySort => $category) {
            $categoryModel = ServiceCategory::query()->firstOrNew(['slug' => $category['slug']]);

            $categoryModel->name = ['ar' => $category['ar'], 'en' => $category['en']];
            $categoryModel->icon = $category['icon'];
            $categoryModel->sort = $categorySort;

            if (! $categoryModel->exists) {
                $categoryModel->status = PublishStatus::Draft;
            }

            $categoryModel->save();

            foreach ($category['services'] as $serviceSort => $service) {
                $serviceModel = Service::query()->firstOrNew(['slug' => $service['slug']]);

                $serviceModel->service_category_id = $categoryModel->id;
                $serviceModel->name = ['ar' => $service['ar'], 'en' => $service['en']];
                $serviceModel->sort = $serviceSort;

                if (! $serviceModel->exists) {
                    $serviceModel->status = PublishStatus::Draft;
                    $serviceModel->published_at = null;
                }

                $serviceModel->save();
            }
        }
    }
}
