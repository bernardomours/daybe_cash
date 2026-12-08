<?php

namespace App\Models\Concerns;

use App\Exceptions\ClosedMonthException;
use App\Models\Month;
use Illuminate\Database\Eloquent\Model;

/** Nada que pertença a um mês fechado pode ser criado, alterado ou apagado. */
trait LockedWhenMonthCloses
{
    protected static function bootLockedWhenMonthCloses(): void
    {
        $guard = function (Model $model): void {
            $monthIds = array_filter([$model->getAttribute('month_id'), $model->getOriginal('month_id')]);

            foreach (array_unique($monthIds) as $monthId) {
                if (Month::isClosedById((int) $monthId)) {
                    throw new ClosedMonthException;
                }
            }
        };

        static::saving($guard);
        static::deleting($guard);
    }
}
