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
     * Stored as a list of {"key", "es", "en", "other"?, "hidden"?}; "other" options take free text.
     * Options removed in the admin stay stored as "hidden" so past answers keep their label:
     * diners don't see them; reports and alerts ask for them with $withHidden.
     */
    public function choices(bool $withHidden = false): array
    {
        $out = [];
        foreach ((array) $this->options as $opt) {
            if (is_array($opt) && isset($opt['key'], $opt['es']) && ($withHidden || empty($opt['hidden']))) {
                $out[(string) $opt['key']] = [
                    'es' => (string) $opt['es'],
                    'en' => (string) ($opt['en'] ?? $opt['es']),
                    'other' => ! empty($opt['other']),
                    'hidden' => ! empty($opt['hidden']),
                ];
            }
        }

        return $out;
    }
}
