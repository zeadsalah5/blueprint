<?php

declare(strict_types=1);

namespace Finishing\Notifications\Support;

use Finishing\Notifications\Data\MessageText;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Models\NotificationTemplate;
use Illuminate\Support\Facades\Lang;

/** The words in force for each message: the office's, or else the original. */
final class TemplateBook
{
    /** Nice to have in a message. Leaving any other out would send one that says less than it must. */
    private const array OPTIONAL = ['name', 'project', 'brand', 'title'];

    public function current(MessageKind $kind, string $locale): MessageText
    {
        $own = NotificationTemplate::query()->where('kind', $kind)->where('locale', $locale)->first();

        return $own === null ? $this->original($kind, $locale) : new MessageText($own->subject, $own->body, $own->note);
    }

    public function original(MessageKind $kind, string $locale): MessageText
    {
        $source = $kind->source();
        $join = static fn (array $keys): string => implode("\n\n", array_map(static fn (string $key): string => self::line($key, $kind, $locale), $keys));

        return new MessageText(self::line($source->subject, $kind, $locale), $join($source->body), $source->note === [] ? null : $join($source->note));
    }

    public function button(MessageKind $kind, string $locale): ?string
    {
        $key = $kind->source()->button;

        return $key === null ? null : (string) Lang::get($key, [], $locale);
    }

    /** @return list<string> */
    public function required(MessageKind $kind): array
    {
        return array_values(array_diff($this->original($kind, 'ar')->placeholders(), self::OPTIONAL));
    }

    /** Laravel writes :name and the editor {name}. Only this message's own words are turned round. */
    private static function line(string $key, MessageKind $kind, string $locale): string
    {
        $braces = [];

        foreach (array_keys($kind->words()) as $word) {
            $braces[$word] = '{'.$word.'}';
        }

        return (string) Lang::get($key, $braces, $locale);
    }
}
