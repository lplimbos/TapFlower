<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'period_start' => 'immutable_date',
            'period_end' => 'immutable_date',
            'data' => 'array',
            'generated_at' => 'datetime',
            'emailed_at' => 'datetime',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    /** Recipients for this restaurant's report: report_email, else alert_email, else the default. @return list<string> */
    public static function recipientsFor(Restaurant $restaurant): array
    {
        $raw = $restaurant->report_email ?: ($restaurant->alert_email ?: config('tapflower.alert_email'));

        return array_values(array_filter(array_map('trim', explode(',', (string) $raw)),
            fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false));
    }
}
