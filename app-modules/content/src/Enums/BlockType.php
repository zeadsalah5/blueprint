<?php

declare(strict_types=1);

namespace Finishing\Content\Enums;

/**
 * The blocks an article body may be made of.
 *
 * The set is closed and it comes from the design board, not from a wish: the
 * `blocks` array in docs/design/pages-desktop-ar/Article.html uses exactly
 * these sixteen. A block the template cannot draw has no business in the
 * editor, and an enum is what stops one appearing.
 */
enum BlockType: string
{
    /** The opening paragraph, set larger — and the AI-answer paragraph the GEO rules ask every page to start with. */
    case Lead = 'lead';
    case Paragraph = 'p';
    /** A paragraph with highlighted runs, stored as segments rather than HTML. */
    case MarkedParagraph = 'mp';
    case Heading2 = 'h2';
    case Heading3 = 'h3';
    case BulletList = 'ul';
    case NumberedList = 'ol';
    case Image = 'img';
    case Gallery = 'gallery';
    case Table = 'table';
    case Quote = 'quote';
    /** A callout; `kind` picks its colour and icon. */
    case Callout = 'box';
    /** A card linking to another article. */
    case InternalLink = 'link';
    /** A card linking to a service. */
    case ServiceCard = 'svc';
    case CallToAction = 'cta';
    case Faq = 'faq';

    /** Only these two become table-of-contents entries. */
    public function isHeading(): bool
    {
        return $this === self::Heading2 || $this === self::Heading3;
    }

    /** Blocks whose text counts towards the reading time. */
    public function isProse(): bool
    {
        return in_array($this, [
            self::Lead, self::Paragraph, self::MarkedParagraph,
            self::BulletList, self::NumberedList, self::Quote, self::Callout,
        ], true);
    }
}
