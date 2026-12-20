<?php

declare(strict_types=1);

namespace Finishing\Core\Database\Factories;

use Finishing\Core\Models\Faq;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Faq>
 */
class FaqFactory extends Factory
{
    protected $model = Faq::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'question' => ['ar' => 'سؤال تجريبي؟', 'en' => 'A sample question?'],
            'answer' => ['ar' => 'إجابة تجريبية.', 'en' => 'A sample answer.'],
            'is_active' => true,
        ];
    }

    public function inactive(): self
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
