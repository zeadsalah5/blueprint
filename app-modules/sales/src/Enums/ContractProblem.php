<?php

declare(strict_types=1);

namespace Finishing\Sales\Enums;

enum ContractProblem: string
{
    case NotReady = 'not_ready';
    case NotOpen = 'not_open';
    case Expired = 'expired';
    case Changed = 'changed';
    case NameMissing = 'name_missing';
    case DrawingMissing = 'drawing_missing';
    case CodeWrong = 'code_wrong';
    case CodeDead = 'code_dead';
    case CodeTooSoon = 'code_too_soon';
    case CodeTooMany = 'code_too_many';
    case CodeNotSent = 'code_not_sent';

    public function message(?string $locale = null): string
    {
        return (string) __('contract.problem.'.$this->value, [], $locale);
    }
}
