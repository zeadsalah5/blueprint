<?php

declare(strict_types=1);

namespace Finishing\Core\Models;

use Illuminate\Database\Eloquent\Relations\MorphPivot;

/**
 * One attachment of a question to a record.
 *
 * A model of its own so the admin can count a question's uses before an
 * editor deletes it: "used on 4 pages" is the difference between detaching
 * and destroying.
 *
 * @property int $faq_id
 * @property string $faqable_type
 * @property int $faqable_id
 * @property int $sort
 */
class Faqable extends MorphPivot
{
    protected $table = 'faqables';

    public $incrementing = true;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sort' => 'integer'];
    }
}
