<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Model;

trait ScopesToClinic
{
    /** Staff may only touch records that belong to their own clinic. */
    protected function authorizeClinic(Model $model): void
    {
        abort_unless((int) $model->getAttribute('clinic_id') === (int) auth()->user()->clinic_id, 403);
    }
}
