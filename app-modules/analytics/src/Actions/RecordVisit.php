<?php

declare(strict_types=1);

namespace Finishing\Analytics\Actions;

use Finishing\Analytics\Data\PageView;
use Finishing\Analytics\Enums\VisitSource;
use Finishing\Analytics\Models\Visit;
use Finishing\Analytics\Support\VisitChannel;
use Finishing\Analytics\Support\VisitLog;
use Finishing\Analytics\Support\VisitorAgent;
use Finishing\Core\Actions\Action;

/** Writes one page view down. The query string is never kept: it can hold what somebody searched for. */
final class RecordVisit implements Action
{
    public function handle(PageView $view): ?Visit
    {
        if (! VisitLog::isOn()) {
            return null;
        }

        $agent = VisitorAgent::parse($view->userAgent);
        $channel = VisitChannel::read($view->referrer, $view->query, $view->host);

        return Visit::query()->create([
            'ip' => $view->ip,
            'path' => mb_substr($view->path, 0, 255),
            'source' => $agent->isAiCrawler ? VisitSource::AiCrawler : $channel->source,
            'source_name' => $agent->isAiCrawler ? $agent->name : $channel->name,
            'is_bot' => $agent->isBot,
            'agent' => $agent->name,
            'device' => $agent->device,
            'referrer_host' => $channel->host,
        ]);
    }
}
