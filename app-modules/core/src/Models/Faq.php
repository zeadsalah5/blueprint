<?php

declare(strict_types=1);

namespace Finishing\Core\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * One question and its answer, attachable to anything public.
 *
 * It is written once and attached where it is asked: the same question about
 * waterproofing belongs on the service, on the areas it is offered in and on
 * the article about it. Before this table each of those kept its own copy
 * (see the migration that moved them), so an answer corrected in one place
 * stayed wrong in the others.
 *
 * The answer is plain text, not rich text. FAQPage JSON-LD may not carry
 * markup, and an answer that renders differently from the one a crawler reads
 * is the kind of mismatch the SEO rules exist to prevent.
 *
 * @property int $id
 * @property string $ulid
 * @property bool $is_active
 * @property-read string $question
 * @property-write array<string, string>|string $question
 * @property-read string $answer
 * @property-write array<string, string>|string $answer
 */
class Faq extends Model
{
    /** @use HasFactory<FaqFactory> */
    use HasFactory;

    use HasTranslations;
    use HasUlid;
    use LogsActivity;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['question', 'answer', 'is_active'];

    /** @var array<int, string> */
    public array $translatable = ['question', 'answer'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'question' => 'array',
            'answer' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): FaqFactory
    {
        return FaqFactory::new();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['question', 'answer', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * The attachment rows themselves, so the admin can say in how many places
     * a question is used before an editor deletes it.
     *
     * @return HasMany<Faqable, $this>
     */
    public function faqables(): HasMany
    {
        return $this->hasMany(Faqable::class);
    }

    /**
     * Everything this FAQ is attached to, of one kind.
     *
     * @template TRelated of Model
     *
     * @param  class-string<TRelated>  $related
     * @return MorphToMany<TRelated, $this>
     */
    public function attachedTo(string $related): MorphToMany
    {
        return $this->morphedByMany($related, 'faqable')->withPivot('sort')->withTimestamps();
    }
}
