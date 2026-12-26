<?php

declare(strict_types=1);

namespace Finishing\Seo\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Core\Support\Locales;
use Finishing\Seo\Support\SeoSources;
use Finishing\Seo\Support\StaticPages;

/**
 * `llms.txt`, generated from the database.
 *
 * The emerging convention for telling a language model what a site is and
 * where its real content lives, in Markdown, at the root. The blueprint
 * treats it as one of the things most competitors in this market are not
 * doing yet (section 5, GEO), and the reason it is generated rather than
 * written is the same reason the sitemap is: a hand-kept list goes stale the
 * first week nobody remembers it exists.
 *
 * It describes and links. It makes no claim the site does not already make:
 * no statistics, no prices, no reviews — a model quoting an invented figure
 * back at a customer is the worst version of the brand rule being broken,
 * because nobody can see it happen.
 */
final class BuildLlmsTxt implements Action
{
    public function __construct(
        private readonly CompanySettings $company,
        private readonly SeoSources $sources,
        private readonly StaticPages $pages,
    ) {}

    public function handle(string $locale = Locales::DEFAULT): string
    {
        $name = $this->translated($this->company->name, $locale) ?? (string) __('brand', [], $locale);
        $lines = ['# '.$name, ''];

        $intro = $this->translated($this->company->intro, $locale)
            ?? $this->translated($this->company->tagline, $locale);

        if ($intro !== null) {
            $lines[] = '> '.$intro;
            $lines[] = '';
        }

        $lines[] = '- Home: '.lroute('home', [], $locale);
        $lines[] = '- Services: '.lroute('services.index', [], $locale);
        $lines[] = '- Areas served: '.lroute('areas.index', [], $locale);

        if (in_array('price-index', $this->pages->names(), true)) {
            $lines[] = '- Price index: '.lroute('price-index', [], $locale).': '.__('index.datasetD', [], $locale);
        }

        $lines[] = '';

        foreach ($this->sources->all() as $source) {
            $entries = [];

            foreach ($source->records() as $record) {
                if (! $record->isSeoIndexable()) {
                    continue;
                }

                $title = trim($record->seoFallbackTitle($locale));

                if ($title === '') {
                    continue;
                }

                $url = lroute($record->seoRouteName(), $record->seoRouteParameters(), $locale);
                $description = $record->seoFallbackDescription($locale);

                $entries[] = $description === null
                    ? '- ['.$title.']('.$url.')'
                    : '- ['.$title.']('.$url.'): '.$this->oneLine($description);
            }

            if ($entries === []) {
                continue;
            }

            $lines[] = '## '.ucfirst($source->type());
            $lines[] = '';
            $lines = array_merge($lines, $entries);
            $lines[] = '';
        }

        $contact = [];

        if ($this->company->primaryPhone() !== null) {
            $contact[] = '- Phone: '.$this->company->primaryPhone();
        }

        if (($this->company->emails[0] ?? null) !== null) {
            $contact[] = '- Email: '.$this->company->emails[0];
        }

        if ($contact !== []) {
            $lines[] = '## Contact';
            $lines[] = '';
            $lines = array_merge($lines, $contact);
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    /**
     * Markdown list items are one line each; a description with a newline in
     * it would break the list for whatever is parsing this.
     */
    private function oneLine(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return mb_strlen($text) > 180 ? mb_substr($text, 0, 179).'…' : $text;
    }

    /**
     * @param  array<string, string>  $field
     */
    private function translated(array $field, string $locale): ?string
    {
        foreach ([$locale, Locales::DEFAULT] as $try) {
            $value = trim((string) ($field[$try] ?? ''));

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }
}
