<?php

declare(strict_types=1);

namespace Finishing\Analytics\Support;

/**
 * What a user agent says about itself: a person's browser, or a program.
 *
 * It is the visitor's own claim. A program that calls itself Firefox is
 * counted as a person, and nothing on a server can tell otherwise.
 */
final readonly class VisitorAgent
{
    /** Read for a model or an answer engine. Checked first: GoogleOther is not Googlebot. */
    private const array AI = [
        'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-User', 'Claude-SearchBot', 'anthropic-ai',
        'PerplexityBot', 'Perplexity-User', 'GoogleOther', 'CCBot', 'Bytespider', 'Amazonbot', 'Applebot-Extended',
        'Meta-ExternalAgent', 'MistralAI-User', 'DuckAssistBot', 'cohere-ai',
    ];

    private const array BOTS = [
        'Googlebot', 'AdsBot-Google', 'Google-InspectionTool', 'Bingbot', 'YandexBot', 'Baiduspider', 'DuckDuckBot',
        'Applebot', 'AhrefsBot', 'SemrushBot', 'MJ12bot', 'DotBot', 'PetalBot', 'facebookexternalhit', 'Twitterbot',
        'LinkedInBot', 'TelegramBot', 'WhatsApp', 'UptimeRobot', 'curl', 'wget', 'python-requests', 'Go-http-client',
        'HeadlessChrome', 'Lighthouse',
    ];

    /** Cubot makes phones. */
    private const string ANY_BOT = '/(?<!cu)bot\b|crawl|spider|slurp|preview|scan|monitor|headless|http-?client|python|java\/|okhttp|axios|node-fetch|libwww|site-check|^mozilla\/5\.0$/i';

    /** In order: Edge and Opera also say Chrome, and Chrome also says Safari. */
    private const array BROWSERS = [
        'Edge' => '/\bEdgA?(iOS)?\//', 'Opera' => '/\bOPR\//', 'Samsung Internet' => '/SamsungBrowser/',
        'Facebook' => '/FBAN|FBAV/', 'Instagram' => '/Instagram/', 'Firefox' => '/Firefox|FxiOS/',
        'Chrome' => '/Chrome|CriOS/', 'Safari' => '/Safari/',
    ];

    private function __construct(
        public bool $isBot,
        public bool $isAiCrawler,
        public ?string $name,
        public ?string $device,
    ) {}

    public static function parse(?string $userAgent): self
    {
        $agent = trim((string) $userAgent);

        foreach (self::AI as $name) {
            if (stripos($agent, $name) !== false) {
                return new self(true, true, $name, null);
            }
        }

        foreach (self::BOTS as $name) {
            if (stripos($agent, $name) !== false) {
                return new self(true, false, $name, null);
            }
        }

        if ($agent === '' || preg_match(self::ANY_BOT, $agent) === 1) {
            return new self(true, false, null, null);
        }

        $device = match (true) {
            preg_match('/iPad|Tablet|Android(?!.*Mobile)/', $agent) === 1 => 'tablet',
            preg_match('/Mobi|iPhone|Android/', $agent) === 1 => 'mobile',
            default => 'desktop',
        };

        foreach (self::BROWSERS as $name => $pattern) {
            if (preg_match($pattern, $agent) === 1) {
                return new self(false, false, $name, $device);
            }
        }

        return new self(false, false, null, $device);
    }
}
