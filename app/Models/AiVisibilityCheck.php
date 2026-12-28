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

    /** The three questions for "Ask them yourself", filled in with this business. */
    public function prompts(): array
    {
        return array_map(fn ($p) => strtr($p, [
            ':service' => $this->service,
            ':area'    => $this->area,
            ':name'    => $this->business_name,
        ]), config('ai-visibility-check.prompts'));
    }
}
