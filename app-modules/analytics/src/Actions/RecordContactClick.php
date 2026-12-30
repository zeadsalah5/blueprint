<?php

declare(strict_types=1);

namespace Finishing\Analytics\Actions;

use Finishing\Analytics\Data\PageView;
use Finishing\Analytics\Enums\ContactType;
use Finishing\Analytics\Enums\VisitSource;
use Finishing\Analytics\Models\ContactClick;
use Finishing\Analytics\Support\VisitLog;
use Finishing\Analytics\Support\VisitorAgent;
use Finishing\Core\Actions\Action;

/** Counts a press on a phone number or a WhatsApp link, credited to the channel that brought the visitor. */
final class RecordContactClick implements Action
{
    public function handle(ContactType $type, PageView $view, VisitSource $channel): ?ContactClick
    {
        if (! VisitLog::isOn() || VisitorAgent::parse($view->userAgent)->isBot) {
            return null;
        }

        return ContactClick::query()->create([
            'type' => $type,
            'ip' => $view->ip,
            'path' => mb_substr($view->path, 0, 255),
            'source' => $channel,
        ]);
    }
}
