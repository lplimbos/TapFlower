<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SurveyTemplate extends Model
{
    protected $guarded = [];

    public function questions(): HasMany { return $this->hasMany(SurveyQuestion::class, 'template_id'); }

    /** Copy this template's questions into a restaurant (idempotent per question key). */
    public function copyTo(Restaurant $restaurant): void
    {
        foreach ($this->questions()->orderBy('position')->get() as $q) {
            SurveyQuestion::firstOrCreate(
                ['restaurant_id' => $restaurant->id, 'key' => $q->key],
                $q->only(['type', 'group', 'prompt', 'options', 'position', 'active']),
            );
        }
    }
}
