<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyQuestion extends Model
{
    public const TYPES = ['rating', 'yesno', 'choice', 'text'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['prompt' => 'array', 'options' => 'array', 'active' => 'boolean'];
    }

    /**
     * Choice options as [key => ['es' => .., 'en' => .., 'other' => bool]].
     * Stored as a list of {"key", "es", "en", "other"?}; "other" options take free text.
     */
    public function choices(): array
    {
        $out = [];
        foreach ((array) $this->options as $opt) {
            if (is_array($opt) && isset($opt['key'], $opt['es'])) {
                $out[(string) $opt['key']] = [
                    'es' => (string) $opt['es'],
                    'en' => (string) ($opt['en'] ?? $opt['es']),
                    'other' => ! empty($opt['other']),
                ];
            }
        }

        return $out;
    }
}
