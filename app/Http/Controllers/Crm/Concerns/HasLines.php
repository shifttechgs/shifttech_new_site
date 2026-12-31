<?php

namespace App\Http\Controllers\Crm\Concerns;

use App\Models\BusinessClient;
use App\Models\BusinessService;
use Illuminate\Http\Request;

/** The priced lines on quotes, invoices and recurring invoices. The form: crm/partials/lines.blade.php */
trait HasLines
{
    /** Rules for the lines. Rows left completely empty are dropped first, so a spare row never blocks saving. */
    protected function lineRules(Request $request): array
    {
        $request->merge(['items' => collect($request->input('items', []))
            ->filter(fn ($i) => is_array($i) && (trim((string) ($i['description'] ?? '')) !== '' || (float) ($i['unit_price'] ?? 0) != 0))
            ->values()->all()]);

        return [
            'items'               => 'array',
            'items.*.description' => 'required|string',
            'items.*.quantity'    => 'required|numeric|min:0',
            'items.*.unit_price'  => 'required|numeric|min:0',
        ];
    }

    /** Active services for "Add from your services", grouped by category. */
    protected function serviceList()
    {
        return BusinessService::where('is_active', true)->orderBy('category')->orderBy('name')->get();
    }

    /** Clients to choose from. Inactive ones are left out unless already chosen. */
    protected function clientList(?string $keep = null)
    {
        return BusinessClient::where(fn ($q) => $q->where('client_type', '!=', 'Inactive')->orWhereNull('client_type')->orWhere('client_id', $keep))
            ->orderBy('company')->orderBy('firstname')->get();
    }
}
