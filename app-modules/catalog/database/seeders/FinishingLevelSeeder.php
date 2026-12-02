<?php

declare(strict_types=1);

namespace Finishing\Catalog\Database\Seeders;

use Finishing\Catalog\Enums\QualityTier;
use Finishing\Catalog\Models\FinishingLevel;
use Illuminate\Database\Seeder;

/**
 * The four finishing levels.
 *
 * Only the names and the order are seeded. `summary` and `included` are left
 * empty on purpose: what a level actually includes is a commitment to the
 * customer, and the brand rule forbids writing one the company has not agreed
 * to. An editor fills them in from /admin, and `is_active` stays false until
 * they have, so a level with no description never renders.
 *
 * There is no price column here at all: a level's rate is time-versioned
 * commercial data and lands in `price_rules` in phase 07 (ADR 11).
 */
class FinishingLevelSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            QualityTier::Economy->value => ['ar' => 'اقتصادي', 'en' => 'Economy'],
            QualityTier::Standard->value => ['ar' => 'متوسط', 'en' => 'Standard'],
            QualityTier::Premium->value => ['ar' => 'مميز', 'en' => 'Premium'],
            QualityTier::SuperLux->value => ['ar' => 'سوبر لوكس', 'en' => 'Super Lux'],
        ];

        foreach (QualityTier::cases() as $sort => $tier) {
            $level = FinishingLevel::query()->firstOrNew(['key' => $tier->value]);

            $level->name = $names[$tier->value];
            $level->slug = str_replace('_', '-', $tier->value);
            $level->sort = $sort;

            if (! $level->exists) {
                $level->is_active = false;
            }

            $level->save();
        }
    }
}
