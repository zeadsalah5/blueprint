<?php

declare(strict_types=1);

namespace Finishing\Core\Concerns;

use Finishing\Core\Data\FaqData;
use Finishing\Core\Models\Faq;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * Attaches shared questions to a record.
 *
 * The relation is `morphToMany`, not `morphMany`: one question is asked of a
 * service, of every area it is offered in and of the article about it, and
 * writing it once is the whole point of the table. `sort` lives on the pivot
 * because the order is per page, not per question.
 */
trait HasFaqs
{
    /**
     * @return MorphToMany<Faq, $this>
     */
    public function faqs(): MorphToMany
    {
        return $this->morphToMany(Faq::class, 'faqable')
            ->withPivot('sort')
            ->withTimestamps()
            ->orderBy('faqables.sort');
    }

    /**
     * The questions this record shows, in one language, ready to render and
     * to become FAQPage JSON-LD.
     *
     * An inactive FAQ is skipped rather than deleted, so retiring a question
     * everywhere is one toggle. A missing translation is skipped too: half an
     * answer in the wrong language is worse than one question fewer.
     *
     * @return list<FaqData>
     */
    public function faqList(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        $out = [];

        foreach ($this->faqs as $faq) {
            if (! $faq->is_active) {
                continue;
            }

            $question = trim((string) $faq->getTranslation('question', $locale, false));
            $answer = trim((string) $faq->getTranslation('answer', $locale, false));

            if ($question === '' || $answer === '') {
                continue;
            }

            $out[] = new FaqData($question, $answer);
        }

        return $out;
    }
}
