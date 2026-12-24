<?php

declare(strict_types=1);

namespace Finishing\Sales\Enums;

enum PublishProblem: string
{
    case NoContract = 'no_contract';
    case NoMail = 'no_mail';

    public function message(): string
    {
        return match ($this) {
            self::NoContract => 'اكتب نص العقد، وجدول دفعات مجموعه 100%، قبل ما تفتح العروض للعملاء.',
            self::NoMail => 'الموقع لسه مش موصّل بإيميل إرسال حقيقي، فكود التوقيع مش هيوصل للعميل.',
        };
    }
}
