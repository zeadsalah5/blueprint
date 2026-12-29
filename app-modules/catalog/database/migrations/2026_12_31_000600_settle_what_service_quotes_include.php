<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Seven service pages listed an item under what the client receives and again
 * under what a quote usually leaves out. The owner settled each one on
 * 2026-12-29 and approved this wording.
 *
 * Only the exact old sentence is replaced, so anything an editor has reworded
 * since is left alone, and a database without this content is not touched.
 */
return new class extends Migration
{
    /** Sentences inside a service's page blocks, by slug. */
    private const array BLOCKS = [
        'villa-finishing' => [
            'الواجهة والمدخل — حسب البنود المتفق عليها.' => 'الواجهة والمدخل — بند منفصل عن التشطيب الداخلي، بيتكتب لو طلبته.',
        ],
        'marble-granite' => [
            'التنظيف والتلميع — حسب المكتوب في عرض السعر.' => 'التنظيف بعد التركيب — والتلميع النهائي بند منفصل لو طلبته.',
        ],
        'wallpaper' => [
            'تجهيز الحيطة — تنظيف وسنفرة وأساس.' => 'تجهيز الحيطة — تنظيف وسنفرة وأساس للحيطة السليمة.',
            'معالجة الرطوبة — قبل الورق لو موجودة.' => 'فحص الرطوبة — ولو موجودة، علاجها بند منفصل قبل الورق.',
            'وعلاج الرطوبة لو موجودة، وسائل أساس.' => 'وفحص الرطوبة، وسائل أساس.',
        ],
        'office-finishing' => [
            'التشطيبات النهائية — وتركيب التجهيزات.' => 'التشطيبات النهائية — وتركيب التجهيزات اللي بتوردها إنت، لو مكتوب في عرض السعر.',
        ],
        'plumbing-works' => [
            'أطقم الصرف والبلاعات — وارتفاعها.' => 'نقاط الأطقم والبلاعات — مواضعها وارتفاعها، وتركيب الأطقم نفسها بند منفصل.',
        ],
        'hvac-works' => [
            'التغذية الكهربائية — دايرة مستقلة.' => 'التغذية الكهربائية — تحديد دايرة مستقلة، وتنفيذها بند منفصل لو مش موجودة.',
        ],
    ];

    /** Whole answers to the service questions. */
    private const array ANSWERS = [
        'تأسيس التكييفات، والعزل واختبار الضغط، والتشوين ونقل المخلفات، ونقاط الكهرباء الإضافية، والألوميتال، والتصميم والتصاريح، والإكسسوارات. اسأل عن كل بند منها مكتوب قبل التوقيع.' => 'العزل، والتشوين ونقل المخلفات، ونقاط الكهرباء الإضافية، وأجهزة التكييف نفسها، والتصميم والتصاريح، والإكسسوارات. اسأل عن كل بند منها مكتوب قبل التوقيع.',
        'التكسير والإزالة، وتغيير المناسيب، والتلميع النهائي لو مطلوب، والحماية بعد التركيب، وقطع خاصة زي الأحواض.' => 'التكسير والإزالة، وتغيير المناسيب، والتلميع النهائي، وقطع خاصة زي الأحواض.',
        'علاج الرطوبة، وإصلاح المحارة، ومعجون أو دهان أساس لو حالة الحيطة مش سليمة.' => 'علاج الرطوبة، وإصلاح المحارة، والمعجون لو الحيطة مش سليمة. حالة الحيطة بتتحدد في المعاينة، وكل بند منها بيتكتب منفصل.',
        'الأثاث والتجهيزات، وأعمال الحريق والإنذار، والتصميم والتصاريح، وتكييف الأجهزة المتخصصة.' => 'شراء الأثاث والتجهيزات، وأعمال الحريق والإنذار، والتصميم والتصاريح، وتكييف الأجهزة المتخصصة.',
        'آه. إعادة التشطيب بتبدأ بالتككسير والإزالة، ووحدات المطور بتبدأ من تعديل التشطيب الموجود، وكل حالة ليها بنودها.' => 'آه. إعادة التشطيب بتبدأ بالتكسير والإزالة، ووحدات المطور بتبدأ من تعديل التشطيب الموجود، وكل حالة ليها بنودها.',
    ];

    public function up(): void
    {
        $this->reword(self::BLOCKS, self::ANSWERS);
    }

    public function down(): void
    {
        $this->reword(array_map(array_flip(...), self::BLOCKS), array_flip(self::ANSWERS));
    }

    /**
     * @param  array<string, array<string, string>>  $blocks
     * @param  array<string, string>  $answers
     */
    private function reword(array $blocks, array $answers): void
    {
        DB::transaction(function () use ($blocks, $answers): void {
            foreach ($blocks as $slug => $sentences) {
                foreach (DB::table('services')->where('slug', $slug)->get(['id', 'body']) as $service) {
                    $body = json_decode((string) $service->body, true);

                    if (! is_array($body)) {
                        continue;
                    }

                    $before = $body;

                    array_walk_recursive($body, static function (mixed &$value) use ($sentences): void {
                        if (is_string($value)) {
                            $value = strtr($value, $sentences);
                        }
                    });

                    if ($body !== $before) {
                        DB::table('services')->where('id', $service->id)->update([
                            'body' => json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }

            foreach (DB::table('faqs')->get(['id', 'answer']) as $faq) {
                $answer = json_decode((string) $faq->answer, true);
                $new = is_array($answer) ? ($answers[$answer['ar'] ?? ''] ?? null) : null;

                if ($new !== null) {
                    DB::table('faqs')->where('id', $faq->id)->update([
                        'answer' => json_encode([...$answer, 'ar' => $new], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }
};
