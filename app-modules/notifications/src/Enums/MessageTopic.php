<?php

declare(strict_types=1);

namespace Finishing\Notifications\Enums;

/** What a customer may turn off. Everything else is about their money, their contract or a visit, and always goes. */
enum MessageTopic: string
{
    case SiteReports = 'site_reports';

    case Checks = 'checks';
}
