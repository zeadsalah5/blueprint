<?php

declare(strict_types=1);

namespace Finishing\Analytics\Support;

use Finishing\Analytics\Enums\VisitSource;

/** Names the channel from the address that was opened and the page that linked to it. */
final readonly class VisitChannel
{
    /** Before the search engines: gemini.google.com is not a search. */
    private const array AI = [
        'chatgpt.com' => 'ChatGPT', 'openai.com' => 'ChatGPT', 'perplexity.ai' => 'Perplexity', 'claude.ai' => 'Claude',
        'gemini.google.com' => 'Gemini', 'copilot.microsoft.com' => 'Copilot', 'chat.deepseek.com' => 'DeepSeek', 'grok.com' => 'Grok',
    ];

    private const array SOCIAL = [
        'facebook.com' => 'Facebook', 'fb.com' => 'Facebook', 'fb.me' => 'Facebook', 'messenger.com' => 'Messenger',
        'instagram.com' => 'Instagram', 'tiktok.com' => 'TikTok', 'youtube.com' => 'YouTube', 'youtu.be' => 'YouTube',
        'linkedin.com' => 'LinkedIn', 'lnkd.in' => 'LinkedIn', 'twitter.com' => 'X', 'x.com' => 'X', 't.co' => 'X',
        'pinterest.com' => 'Pinterest', 'snapchat.com' => 'Snapchat', 'threads.net' => 'Threads', 'threads.com' => 'Threads',
        'whatsapp.com' => 'WhatsApp', 'wa.me' => 'WhatsApp', 't.me' => 'Telegram', 'reddit.com' => 'Reddit',
    ];

    private const array SEARCH = [
        'bing.com' => 'Bing', 'duckduckgo.com' => 'DuckDuckGo', 'ecosia.org' => 'Ecosia', 'baidu.com' => 'Baidu',
        'search.brave.com' => 'Brave',
    ];

    private function __construct(
        public VisitSource $source,
        public ?string $name = null,
        public ?string $host = null,
    ) {}

    /** @param array<array-key, mixed> $query */
    public static function read(?string $referrer, array $query, string $ownHost): self
    {
        $host = self::host($referrer);
        $utm = self::text($query, 'utm_source');

        foreach (['gclid', 'gbraid', 'wbraid'] as $click) {
            if (self::text($query, $click) !== '') {
                return new self(VisitSource::Ads, 'Google Ads', $host);
            }
        }

        if (str_starts_with($utm, 'google') && in_array(self::text($query, 'utm_medium'), ['cpc', 'ppc', 'paid', 'paidsearch'], true)) {
            return new self(VisitSource::Ads, 'Google Ads', $host);
        }

        // Somebody moving from page to page. The campaign that brought them was read on the first one.
        if ($host !== null && $host === self::bare($ownHost)) {
            return new self(VisitSource::Internal);
        }

        // An app opens a link with no referrer, and the campaign is then all there is.
        return self::known($host, $host)
            ?? self::known($utm === '' ? null : $utm, $host)
            ?? match (true) {
                self::text($query, 'fbclid') !== '' => new self(VisitSource::Social, 'Facebook', $host),
                $host !== null => new self(VisitSource::Site, mb_substr($host, 0, 100), $host),
                $utm !== '' => new self(VisitSource::Site, mb_substr($utm, 0, 100)),
                default => new self(VisitSource::Direct),
            };
    }

    private static function known(?string $value, ?string $host): ?self
    {
        if ($value === null) {
            return null;
        }

        foreach ([[VisitSource::Ai, self::AI], [VisitSource::Social, self::SOCIAL], [VisitSource::Search, self::SEARCH]] as [$source, $names]) {
            foreach ($names as $domain => $name) {
                if ($value === $domain || str_ends_with($value, '.'.$domain) || $value === strtolower($name)) {
                    return new self($source, $name, $host);
                }
            }
        }

        // Google and the rest have a domain in every country, and an app of their own.
        // mail.google.com is not a search.
        if (preg_match('/^(?:(?:.+\.)?search\.|news\.)?(google|yahoo|yandex)(?:\.[a-z]{2,3}){0,2}$|^com\.(google)\.android\./', $value, $match) === 1) {
            return new self(VisitSource::Search, ucfirst(end($match)), $host);
        }

        return null;
    }

    private static function host(?string $referrer): ?string
    {
        $host = parse_url((string) $referrer, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? mb_substr(self::bare($host), 0, 190) : null;
    }

    private static function bare(string $host): string
    {
        return (string) preg_replace('/^www\./', '', strtolower($host));
    }

    /** @param array<array-key, mixed> $query */
    private static function text(array $query, string $key): string
    {
        return is_string($query[$key] ?? null) ? strtolower(trim($query[$key])) : '';
    }
}
