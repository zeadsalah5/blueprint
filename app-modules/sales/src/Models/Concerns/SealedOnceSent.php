<?php

declare(strict_types=1);

namespace Finishing\Sales\Models\Concerns;

use LogicException;

/**
 * A sent version is what the customer was shown. It is enforced here and not
 * only left out of the panel, so no later code can quietly rewrite an offer.
 */
trait SealedOnceSent
{
    abstract protected function isSealed(): bool;

    protected static function bootSealedOnceSent(): void
    {
        $refuse = static function (self $model): void {
            if ($model->isSealed()) {
                throw new LogicException('A sent quotation is not changed: make a new version.');
            }
        };

        static::saving($refuse);
        static::deleting($refuse);
    }
}
