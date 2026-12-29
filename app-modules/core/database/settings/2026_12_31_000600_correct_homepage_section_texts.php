<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Two homepage lines that misled a visitor: a button named after projects
 * that opens the services while no project is published, and a sentence
 * written for the admin. Only the original wording is replaced, so a line the
 * owner has already reworded is left alone.
 */
return new class extends SettingsMigration
{
    private const array TEXTS = [
        'ar' => [
            'heroExplore' => ['استكشف أعمالنا', 'استكشف خدماتنا'],
            'areaText' => [
                'تُعرض فقط المناطق التي نعمل بها فعليًا وتُدار من لوحة التحكم. منطقتك مش موجودة؟ كلّمنا.',
                'دي المناطق اللي بنشتغل فيها. منطقتك مش موجودة؟ كلّمنا.',
            ],
        ],
        'en' => [
            'heroExplore' => ['Explore Our Projects', 'Explore Our Services'],
            'areaText' => [
                'Only areas where we actually operate are listed, managed from the admin. Don’t see yours? Ask us.',
                'These are the areas we work in. Don’t see yours? Ask us.',
            ],
        ],
    ];

    public function up(): void
    {
        $this->swap(0, 1);
    }

    public function down(): void
    {
        $this->swap(1, 0);
    }

    private function swap(int $from, int $to): void
    {
        $this->migrator->update('homepage.section_texts', static function (array|object $texts) use ($from, $to): array {
            // The migrator hands a stored map over as nested objects.
            $texts = (array) json_decode(json_encode($texts, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);

            foreach (self::TEXTS as $locale => $lines) {
                foreach ($lines as $key => $wording) {
                    if (($texts[$locale][$key] ?? null) === $wording[$from]) {
                        $texts[$locale][$key] = $wording[$to];
                    }
                }
            }

            return $texts;
        });
    }
};
