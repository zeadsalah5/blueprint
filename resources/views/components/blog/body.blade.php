{{--
    The article body.

    One component for the sixteen block types, because they share a reading
    column and differ only in what they draw inside it. The set is closed
    (Finishing\Content\Enums\BlockType), so an unknown type cannot reach
    here — ArticleBody drops it while reading.

    Headings carry the anchors the table of contents links to, derived by
    the same code that built the TOC, so the two can never disagree.
--}}
@props(['article'])

@php
    use Finishing\Content\Enums\BlockType;
    use Finishing\Content\Enums\CalloutKind;
    use Finishing\Core\Support\LocalisedList;
    use Finishing\Core\Support\LocalisedUrl;

    $locale = app()->getLocale();

    /** One `locale => text` leaf. */
    $text = function (array $data, string $key) use ($locale): ?string {
        $field = $data[$key] ?? null;

        return is_array($field) ? LocalisedList::translated($field, $locale) : null;
    };

    /** The rows of a repeater inside a block. */
    $rows = static function (array $data, string $key): array {
        $value = $data[$key] ?? [];

        return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    };

    // The headings are numbered as the TOC numbered them, so a duplicate
    // heading gets the same "-2" suffix in both.
    $anchors = array_column($article->headings, 'id');
    $headingIndex = 0;
@endphp

<div class="art">
    @foreach ($article->blocks as [$type, $data])
        @switch ($type)

            @case (BlockType::Lead)
                @if ($value = $text($data, 'text'))
                    <p class="t-lead">{{ $value }}</p>
                @endif
                @break

            @case (BlockType::Paragraph)
                @if ($value = $text($data, 'text'))
                    <p>{{ $value }}</p>
                @endif
                @break

            @case (BlockType::MarkedParagraph)
                @php $segments = $rows($data, 'segments'); @endphp
                @if ($segments !== [])
                    <p>@foreach ($segments as $segment)@php $piece = $text($segment, 'text'); @endphp @if ($piece)@if (($segment['mark'] ?? false))<mark>{{ $piece }}</mark>@else{{ $piece }}@endif @endif @endforeach</p>
                @endif
                @break

            @case (BlockType::Heading2)
            @case (BlockType::Heading3)
                @php
                    $value = $text($data, 'text');
                    $id = $anchors[$headingIndex] ?? null;
                    if ($value) { $headingIndex++; }
                @endphp
                @if ($value)
                    @if ($type === BlockType::Heading2)
                        <h2 @if ($id) id="{{ $id }}" @endif>{{ $value }}</h2>
                    @else
                        <h3 @if ($id) id="{{ $id }}" @endif>{{ $value }}</h3>
                    @endif
                @endif
                @break

            @case (BlockType::BulletList)
            @case (BlockType::NumberedList)
                @php $items = $rows($data, 'items'); @endphp
                @if ($items !== [])
                    @if ($type === BlockType::BulletList)<ul>@else<ol>@endif
                        @foreach ($items as $item)
                            @if ($value = $text($item, 'text'))<li><span>{{ $value }}</span></li>@endif
                        @endforeach
                    @if ($type === BlockType::BulletList)</ul>@else</ol>@endif
                @endif
                @break

            @case (BlockType::Image)
                <figure>
                    <x-ui.figure
                        :image="$article->cover"
                        :variant="$article->placeholder"
                        :ratio="1.6"
                        :label="$text($data, 'caption') ?? false"
                    />
                    @if ($caption = $text($data, 'caption'))
                        <figcaption><x-ui.icon name="image" size="sm" />{{ $caption }}</figcaption>
                    @endif
                </figure>
                @break

            @case (BlockType::Gallery)
                @php $items = $rows($data, 'items'); @endphp
                @if ($items !== [])
                    <div class="g g2" style="gap: 16px; margin: 36px 0">
                        @foreach ($items as $index => $item)
                            <figure style="margin: 0">
                                <x-ui.figure
                                    :variant="'v'.((($index + 1) % 9) + 1)"
                                    :ratio="1.4"
                                    :label="$text($item, 'caption') ?? false"
                                />
                                @if ($caption = $text($item, 'caption'))
                                    <figcaption>{{ $caption }}</figcaption>
                                @endif
                            </figure>
                        @endforeach
                    </div>
                @endif
                @break

            @case (BlockType::Table)
                @php $tableRows = $rows($data, 'rows'); @endphp
                @if ($tableRows !== [])
                    <div class="tblw" style="margin: 36px 0">
                        <table class="atbl">
                            @if ($caption = $text($data, 'caption'))
                                <caption>{{ $caption }}</caption>
                            @endif
                            @foreach ($tableRows as $rowIndex => $row)
                                @php $cells = $rows($row, 'cells'); @endphp
                                @continue ($cells === [])
                                @if ($rowIndex === 0 && ($data['has_head'] ?? true))
                                    <thead><tr>
                                        @foreach ($cells as $cell)<th scope="col">{{ $text($cell, 'text') }}</th>@endforeach
                                    </tr></thead>
                                    @continue
                                @endif
                                @if ($rowIndex === (($data['has_head'] ?? true) ? 1 : 0))<tbody>@endif
                                <tr>@foreach ($cells as $cell)<td>{{ $text($cell, 'text') }}</td>@endforeach</tr>
                                @if ($rowIndex === count($tableRows) - 1)</tbody>@endif
                            @endforeach
                        </table>
                    </div>
                @endif
                @break

            @case (BlockType::Quote)
                @if ($value = $text($data, 'text'))
                    <blockquote>
                        {{ $value }}
                        @if ($cite = $text($data, 'cite'))<cite>{{ $cite }}</cite>@endif
                    </blockquote>
                @endif
                @break

            @case (BlockType::Callout)
                @php
                    $kind = CalloutKind::tryFrom(is_string($data['kind'] ?? null) ? $data['kind'] : '') ?? CalloutKind::Info;
                    $value = $text($data, 'text');
                @endphp
                @if ($value)
                    <aside class="note" style="margin: 32px 0">
                        <p class="t-caption t-bold row" style="gap: 8px; margin-bottom: 6px">
                            <x-ui.icon :name="$kind->icon()" size="sm" />
                            {{ $text($data, 'heading') ?? __($kind->labelKey()) }}
                        </p>
                        <p class="t-body t-small" style="margin: 0">{{ $value }}</p>
                    </aside>
                @endif
                @break

            @case (BlockType::InternalLink)
                @if (($url = $data['url'] ?? null) && is_string($url) && ($value = $text($data, 'text')))
                    <a class="ilink" href="{{ LocalisedUrl::for($url, $locale) }}">
                        <div class="col" style="gap: 4px; flex: 1">
                            <span class="t-caption t-bold t-muted">{{ $text($data, 'heading') ?? __('blog.readArt') }}</span>
                            <span class="t-h4">{{ $value }}</span>
                        </div>
                        <x-ui.icon name="arrowL" size="sm" class="ic-flip arr" />
                    </a>
                @endif
                @break

            @case (BlockType::ServiceCard)
                @if (($url = $data['url'] ?? null) && is_string($url) && ($value = $text($data, 'text')))
                    <a class="isvc" href="{{ LocalisedUrl::for($url, $locale) }}">
                        <x-ui.figure :variant="$article->placeholder" :ratio="1.3" />
                        <div class="col" style="gap: 6px">
                            <span class="t-h4">{{ $value }}</span>
                            @if ($summary = $text($data, 'summary'))
                                <span class="t-small t-muted">{{ $summary }}</span>
                            @endif
                        </div>
                        <x-ui.icon name="arrowL" size="sm" class="ic-flip arr" />
                    </a>
                @endif
                @break

            @case (BlockType::CallToAction)
                <div class="icta">
                    <div class="col" style="gap: 0">
                        <p class="t-h4">{{ $text($data, 'heading') ?? __('article.ctxT') }}</p>
                        <p>{{ $text($data, 'text') ?? __('article.ctxD') }}</p>
                    </div>
                    <a class="btn btn-light" href="{{ lroute('services.index') }}">
                        {{ $text($data, 'button') ?? __('article.ctxB') }}
                    </a>
                </div>
                @break

            @case (BlockType::Faq)
                @php $items = $rows($data, 'items'); @endphp
                @if ($items !== [])
                    <h2 id="faq" style="margin-top: 48px">{{ $text($data, 'heading') ?? __('article.faqT') }}</h2>
                    @foreach ($items as $item)
                        @php
                            $question = $text($item, 'question');
                            $answer = $text($item, 'answer');
                        @endphp
                        @if ($question && $answer)
                            <details class="faq">
                                <summary>{{ $question }}<span class="ic"><x-ui.icon name="plus" size="sm" /></span></summary>
                                <div class="ans"><p class="t-body">{{ $answer }}</p></div>
                            </details>
                        @endif
                    @endforeach
                @endif
                @break

        @endswitch
    @endforeach
</div>
