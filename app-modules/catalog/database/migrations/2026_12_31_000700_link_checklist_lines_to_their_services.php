<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Points the checklist lines of the whole-unit services at the service each
 * one names, and shows the cost auditor on the apartment page.
 *
 * A line is matched on the words before its dash, exactly. One the owner has
 * reworded, or already linked, is left alone; so is a service that is missing.
 */
return new class extends Migration
{
    /** @var array<string, array<string, string>> service slug => line title => linked service slug */
    private const array LINKS = [
        'apartment-finishing' => [
            'تمديدات الكهرباء' => 'electrical-works',
            'تمديدات السباكة' => 'plumbing-works',
            'تأسيس التكييفات' => 'hvac-works',
            'الأرضيات' => 'ceramic-porcelain',
            'أعمال الجبس بورد' => 'gypsum-board',
            'الدهانات' => 'interior-painting',
        ],
        'villa-finishing' => [
            'تمديدات الكهرباء' => 'electrical-works',
            'تمديدات السباكة' => 'plumbing-works',
            'تأسيس التكييفات' => 'hvac-works',
            'الأرضيات والرخام' => 'marble-granite',
            'أعمال الجبس بورد' => 'gypsum-board',
            'الدهانات' => 'interior-painting',
        ],
        'office-finishing' => [
            'تمديدات الكهرباء' => 'electrical-works',
            'تمديدات السباكة' => 'plumbing-works',
            'التكييف والتهوية' => 'hvac-works',
            'الأسقف والجبس' => 'gypsum-board',
            'الدهانات' => 'interior-painting',
        ],
    ];

    private const string WITH_AUDITOR = 'apartment-finishing';

    public function up(): void
    {
        $ulids = DB::table('services')->whereNull('deleted_at')->pluck('ulid', 'slug')->all();

        $this->eachChecklist(function (array $data, string $slug) use ($ulids): array {
            foreach ($data['items'] ?? [] as $key => $item) {
                $title = explode(' — ', (string) ($item['text']['ar'] ?? ''), 2)[0];
                $ulid = $ulids[self::LINKS[$slug][$title] ?? ''] ?? null;

                if ($ulid !== null && ($item['service_ulid'] ?? null) === null) {
                    $data['items'][$key]['service_ulid'] = $ulid;
                }
            }

            return $slug === self::WITH_AUDITOR ? [...$data, 'show_auditor' => true] : $data;
        });
    }

    public function down(): void
    {
        $this->eachChecklist(function (array $data): array {
            foreach (array_keys($data['items'] ?? []) as $key) {
                unset($data['items'][$key]['service_ulid']);
            }

            unset($data['show_auditor']);

            return $data;
        });
    }

    /** @param  Closure(array<string, mixed>, string): array<string, mixed>  $change */
    private function eachChecklist(Closure $change): void
    {
        DB::transaction(function () use ($change): void {
            foreach (DB::table('services')->whereIn('slug', array_keys(self::LINKS))->get(['id', 'slug', 'body']) as $service) {
                $body = json_decode((string) $service->body, true);

                if (! is_array($body)) {
                    continue;
                }

                $before = $body;

                foreach ($body as $index => $block) {
                    if (($block['type'] ?? null) === 'checklist' && is_array($block['data'] ?? null)) {
                        $body[$index]['data'] = $change($block['data'], $service->slug);
                    }
                }

                if ($body !== $before) {
                    DB::table('services')->where('id', $service->id)->update([
                        'body' => json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }
};
