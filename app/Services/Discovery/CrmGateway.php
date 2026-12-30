<?php

namespace App\Services\Discovery;

use App\Models\Discovery;

/**
 * What discovery needs from the CRM. LuminiiCrm is the real one (same app, same database). Another
 * CRM would implement this; anything thrown here is caught by the sync job, shown to staff and retried.
 */
interface CrmGateway
{
    /** Put the discovery's current status on its lead. Must be safe to call twice. */
    public function sync(Discovery $discovery): void;

    /** Move the lead to Qualified, unless it is already further along. */
    public function qualify(Discovery $discovery): void;
}
