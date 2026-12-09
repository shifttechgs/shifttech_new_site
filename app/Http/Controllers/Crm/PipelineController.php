<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Lead;
use Illuminate\Http\Request;

/**
 * The sales pipeline: every lead on a kanban board, one column per funnel status.
 * Cards are dragged between columns (or moved with the card's menu); a move to
 * Converted turns the lead into a client, the same as "Convert to client".
 */
class PipelineController extends Controller
{
    public function index(Request $request)
    {
        $funnel = LeadsController::FUNNEL;

        $query = Lead::query()
            ->when($request->filled('source'), fn ($q) => $q->where('source', $request->source))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . trim($request->q) . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('company', 'like', $term)
                    ->orWhere('email', 'like', $term)->orWhere('lead_id', 'like', $term));
            })
            ->orderByRaw("CASE priority WHEN 'Urgent' THEN 0 WHEN 'High' THEN 1 WHEN 'Normal' THEN 2 WHEN 'Low' THEN 3 ELSE 4 END")
            ->orderBy('created_at', 'asc');

        // closed and converted leads only from the last 90 days, so the board stays about live work
        $leads = $query->where(fn ($q) => $q->whereNotIn('status', ['Converted', 'Closed'])
                ->orWhere('updated_at', '>=', now()->subDays(90)))
            ->get();

        $columns = collect($funnel)->mapWithKeys(fn ($s) => [$s => $leads->where('status', $s)->values()]);
        $open = $leads->whereNotIn('status', ['Converted', 'Closed']);

        return view('crm.pipeline.index', [
            'columns' => $columns,
            'funnel'  => $funnel,
            'sources' => Lead::sourceOptions(),
            'stats'   => [
                'open'   => $open->count(),
                'value'  => (float) $open->sum('budget'),
                'stale'  => $open->filter(fn ($l) => self::isStale($l))->count(),
                'urgent' => $open->whereIn('priority', ['Urgent', 'High'])->count(),
            ],
        ]);
    }

    /** Moves a lead to another column. JSON for the board's drag and drop, a redirect otherwise. */
    public function move(Request $request, Lead $lead)
    {
        $data = $request->validate(['status' => 'required|in:' . implode(',', LeadsController::FUNNEL)]);
        $was = $lead->status;
        $client = null;

        if ($data['status'] === 'Converted') {
            [$client] = LeadsController::convertToClient($lead);
        } elseif ($was !== $data['status']) {
            $update = ['status' => $data['status']];
            if ($data['status'] === 'Contacted' && ! $lead->contacted_at) $update['contacted_at'] = now();
            $lead->update($update);
            ActivityLog::record('status', 'Lead', $lead->lead_id, "Lead {$lead->name}: {$was} → {$lead->status}");
        }

        $lead->refresh();
        [$action, $tone] = LeadsController::nextAction($lead);
        $message = $client ? "{$lead->name} is now a client." : "{$lead->name} moved to {$lead->status}.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok'      => true,
                'status'  => $lead->status,
                'action'  => $action,
                'tone'    => $tone,
                'stale'   => self::isStale($lead),
                'client'  => $client ? route('crm.clients.show', $client) : null,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /** More than 3 days in New or Contacted without moving on. */
    public static function isStale(Lead $lead): bool
    {
        return in_array($lead->status, ['New', 'Contacted'], true) && $lead->updated_at->lt(now()->subDays(3));
    }
}
