<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * One run of the free AI visibility check. The UUID is the share link, so results cannot be
 * guessed or listed. See config/ai-visibility-check.php and App\Services\AiVisibility\SiteScanner.
 */
class AiVisibilityCheck extends Model
{
    use HasUuids;

    protected $fillable = ['url', 'domain', 'business_name', 'service', 'area', 'result', 'score', 'speed', 'lead_id', 'ip_address'];

    protected $casts = ['result' => 'array'];

    /**
     * The questions for "Ask them yourself", filled in with this business. A question needing
     * something the check could not work out (no service, area or name) is left out.
     */
    public function prompts(): array
    {
        $fill = [':service' => $this->serviceWords(), ':area' => $this->area, ':name' => $this->business_name];

        return array_values(array_filter(array_map(function ($p) use ($fill) {
            foreach ($fill as $k => $v) {
                if (str_contains($p, $k) && blank($v)) return null;
            }
            return strtr($p, $fill);
        }, config('ai-visibility-check.prompts'))));
    }

    /**
     * The service as words for a sentence: one read from a title keeps its capitals ("Emergency
     * Plumbers"), so lower-case it, keeping acronyms ("AI", "HVAC").
     */
    public function serviceWords(): ?string
    {
        return $this->service === null ? null
            : preg_replace_callback('/\b\p{Lu}[\p{Ll}]+\b/u', fn ($m) => mb_strtolower($m[0]), $this->service);
    }

    /** What to call the business when its name is unknown: the domain. */
    public function label(): string
    {
        return $this->business_name ?: $this->domain;
    }
}
