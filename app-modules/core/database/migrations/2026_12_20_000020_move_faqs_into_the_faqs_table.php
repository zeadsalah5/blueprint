<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\LandingPage;
use Finishing\Catalog\Models\Service;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Moves every FAQ already written into the polymorphic table, then drops the
 * places they used to live.
 *
 * Three shapes have to be read, because three features grew their own:
 *
 *   - `areas.faqs` and `landing_pages.faqs`: a list of rows with flat
 *     per-locale keys, `question_ar` / `answer_en` (ADR 37).
 *   - the `faqs` Builder block inside `services.body`: items whose question
 *     and answer are each a `locale => text` map, the answer rich text.
 *
 * The service answers are rich text, so they are reduced to the plain string
 * the table holds — the same reduction `GetServicePage` was doing on read, and
 * the same one FAQPage JSON-LD needs.
 *
 * Nothing is deleted before its rows are written: the columns are dropped at
 * the end of `up()`, after every insert has succeeded.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->moveFlatColumn('areas', Area::class);
        $this->moveFlatColumn('landing_pages', LandingPage::class);
        $this->moveServiceBlocks();

        Schema::table('areas', function (Blueprint $table): void {
            $table->dropColumn('faqs');
        });

        Schema::table('landing_pages', function (Blueprint $table): void {
            $table->dropColumn('faqs');
        });
    }

    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table): void {
            $table->json('faqs')->nullable()->after('notes');
        });

        Schema::table('landing_pages', function (Blueprint $table): void {
            $table->json('faqs')->nullable()->after('steps');
        });

        // The rows themselves stay in `faqs`: putting them back into three
        // different shapes would be a second guess at data this migration
        // already normalised, and the columns are nullable.
    }

    /**
     * `areas` and `landing_pages`: a JSON list with flat per-locale keys.
     */
    private function moveFlatColumn(string $table, string $morphClass): void
    {
        foreach (DB::table($table)->select('id', 'faqs')->orderBy('id')->cursor() as $row) {
            $rows = $this->decode($row->faqs);

            $sort = 0;

            foreach ($rows as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $this->store(
                    question: $this->flat($item, 'question'),
                    answer: $this->flat($item, 'answer'),
                    morphClass: $morphClass,
                    id: (int) $row->id,
                    sort: $sort++,
                );
            }
        }
    }

    /**
     * `services.body`: the Builder block named `faqs`.
     */
    private function moveServiceBlocks(): void
    {
        foreach (DB::table('services')->select('id', 'body')->orderBy('id')->cursor() as $row) {
            $sort = 0;

            foreach ($this->decode($row->body) as $block) {
                if (! is_array($block) || ($block['type'] ?? null) !== 'faqs') {
                    continue;
                }

                $items = $block['data']['items'] ?? [];

                if (! is_array($items)) {
                    continue;
                }

                foreach ($items as $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $this->store(
                        question: $this->mapped($item, 'question'),
                        answer: $this->mapped($item, 'answer', stripTags: true),
                        morphClass: Service::class,
                        id: (int) $row->id,
                        sort: $sort++,
                    );
                }
            }
        }
    }

    /**
     * @param  array<string, string>  $question
     * @param  array<string, string>  $answer
     */
    private function store(array $question, array $answer, string $morphClass, int $id, int $sort): void
    {
        if ($question === [] || $answer === []) {
            return;
        }

        $now = now();

        $faqId = DB::table('faqs')->insertGetId([
            'ulid' => (string) Str::ulid(),
            'question' => json_encode($question, JSON_UNESCAPED_UNICODE),
            'answer' => json_encode($answer, JSON_UNESCAPED_UNICODE),
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('faqables')->insert([
            'faq_id' => $faqId,
            'faqable_type' => $morphClass,
            'faqable_id' => $id,
            'sort' => $sort,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * `question_ar` / `question_en` -> `['ar' => ..., 'en' => ...]`.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, string>
     */
    private function flat(array $item, string $key): array
    {
        $out = [];

        foreach (['ar', 'en'] as $locale) {
            $value = $item["{$key}_{$locale}"] ?? null;

            if (is_string($value) && trim($value) !== '') {
                $out[$locale] = trim($value);
            }
        }

        return $out;
    }

    /**
     * An already-translated map, optionally reduced from rich text.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, string>
     */
    private function mapped(array $item, string $key, bool $stripTags = false): array
    {
        $field = $item[$key] ?? null;

        if (! is_array($field)) {
            return [];
        }

        $out = [];

        foreach (['ar', 'en'] as $locale) {
            $value = $field[$locale] ?? null;

            if (! is_string($value)) {
                continue;
            }

            if ($stripTags) {
                $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }

            if (trim($value) !== '') {
                $out[$locale] = trim($value);
            }
        }

        return $out;
    }

    /**
     * @return array<int|string, mixed>
     */
    private function decode(mixed $raw): array
    {
        if (! is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }
};
