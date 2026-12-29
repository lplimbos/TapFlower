<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Restaurant extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'branding' => 'array',
            'branding_original' => 'array',
            'card_template' => 'array',
            'enabled_blocks' => 'array',
            'modules' => 'array',
            'content_edited_at' => 'datetime',
            'links' => 'array',
            'content' => 'array',
            'texts' => 'array',
            'survey_settings' => 'array',
            'locales' => 'array',
            'active' => 'boolean',
            'report_weeks_from' => 'immutable_date',   // WeeklyReport::weekStart()
        ];
    }

    public function waiters(): HasMany { return $this->hasMany(Waiter::class); }
    public function cards(): HasMany { return $this->hasMany(Card::class); }
    public function questions(): HasMany { return $this->hasMany(SurveyQuestion::class); }
    public function users(): \Illuminate\Database\Eloquent\Relations\BelongsToMany { return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps(); }
    public function branches(): HasMany { return $this->hasMany(Branch::class)->orderBy('position')->orderBy('id'); }

    /**
     * Wording for $key as ['es' => .., 'en' => ..]: the restaurant's own text if set,
     * otherwise the default wording from lang/{es,en}/tap.php.
     */
    public function text(string $key): array
    {
        $own = $this->texts[$key] ?? null;
        if (is_array($own) && ($own['es'] ?? '') !== '') {
            return ['es' => $own['es'], 'en' => ($own['en'] ?? '') !== '' ? $own['en'] : $own['es']];
        }

        return ['es' => __("tap.{$key}", [], 'es'), 'en' => __("tap.{$key}", [], 'en')];
    }

    /** Has Marketing Sunflower granted this module (App\Support\Modules) to the restaurant? */
    public function hasModule(string $key): bool
    {
        return \App\Support\Modules::has($this, $key);
    }

    /** The branch /{slug} opens, and the one cards without a branch belong to. */
    public function defaultBranch(): ?Branch
    {
        // Not via branches(): its position ordering would come before is_default.
        return $this->hasMany(Branch::class)->where('active', true)
            ->orderByDesc('is_default')->orderBy('position')->orderBy('id')->first();
    }

    /**
     * Review links shown for $branch. A branch without its own links uses the default branch's,
     * so a new branch works before its Google/TripAdvisor pages exist (data change only, no code).
     *
     * @return array<string, string>
     */
    public function reviewLinksFor(?Branch $branch): array
    {
        $links = $branch?->ownReviewLinks() ?? [];
        if ($links === [] && ($default = $this->defaultBranch()) && $default->id !== $branch?->id) {
            $links = $default->ownReviewLinks();
        }

        return $links;
    }
}
