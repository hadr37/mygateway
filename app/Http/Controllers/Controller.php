<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;

abstract class Controller
{
    /** 404 unless the record belongs to the signed-in user. */
    protected function owned(Model $model): Model
    {
        abort_unless((int) $model->getAttribute('user_id') === (int) auth()->id(), 404);

        return $model;
    }
}
