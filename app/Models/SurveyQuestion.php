<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyQuestion extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['prompt' => 'array', 'options' => 'array', 'active' => 'boolean'];
    }
}
