<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Concerns\HasPerPageSelector;
use App\Models\ActivityLog;
use App\Models\BusinessClient;
use App\Models\ClientRequest;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RequestController extends Controller
{
    use HasPerPageSelector;

    /** Requests from clients, the most urgent first. */
    public function index(Request $request)
    {
        $status = (string) $request->get('status');
        $all = ClientRequest::with('client')->orderBy('created_at')->get()->each(fn ($r) => $r->step = $this->step($r));
        $find = mb_strtolower(trim((string) $request->get('q')));
        $list = $all->when($status !== '', fn ($c) => $c->where('status', $status))
            ->when($request->get('priority'), fn ($c, $p) => $c->where('priority', $p))
            ->when($find !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower("{$r->title} {$r->description} {$r->client?->full_name} {$r->client?->company}"), $find)))
            ->sortBy(fn ($r) => $r->step['rank'])->values();
        $open = $all->whereIn('status', ['New', 'InReview', 'Quoted', 'Approved']);

        return view('crm.requests.index', [
            'requests' => $this->pageOf($list, $request),
            'status'   => $status,
            'counts'   => ['' => $all->count()] + $all->countBy('status')->all(),
            'first'    => $open->sortBy(fn ($r) => $r->step['rank'])->first(),
            'waiting'  => $all->whereIn('status', ['New', 'InReview'])->count(),
        ]);
    }

    /** What to do next: urgent ones first, then the longest wait. */
    private function step(ClientRequest $r): array
    {
        $days = (int) $r->updated_at->diffInDays(now());
        [$say, $late] = match (true) {
            $r->status === 'New' && $r->priority === 'Urgent' => ['Read it now', true],
            $r->status === 'New'                     => ['Read it', $days > 3],
            $r->status === 'InReview' && $days > 3   => ['Send the quote now', true],
            $r->status === 'InReview'                => ['Write the quote', false],
            $r->status === 'Quoted' && $days > 5     => ['Ask for a decision', true],
            $r->status === 'Quoted'                  => ['Wait for their answer', false],
            $r->status === 'Approved'                => ['Start the project', false],
            default                                  => ['Closed', false],
        };
        $rank = ($r->status === 'Closed' ? 100 : 0) + (array_search($r->priority, ['Urgent', 'High', 'Medium', 'Low'], true) ?: ($r->priority === 'Urgent' ? 0 : 2)) * 10 + ($late ? 0 : 5);

        return compact('say', 'late', 'rank');
    }

    public function show(ClientRequest $clientRequest)
    {
        $clientRequest->load('client', 'service');
        $quote = Quote::where('request_id', $clientRequest->request_id)->latest('id')->first();

        return view('crm.requests.show', ['clientRequest' => $clientRequest, 'step' => $this->step($clientRequest), 'quote' => $quote]);
    }

    public function create(Request $request)
    {
        return view('crm.requests.create', ['clients' => $this->clients(), 'clientId' => $request->get('client_id')]);
    }

    private function clients()
    {
        return BusinessClient::orderBy('company')->orderBy('firstname')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id'        => 'required|exists:business_clients,client_id',
            'title'            => 'required|string|max:255',
            'description'      => 'nullable|string',
            'status'           => 'required|in:New,InReview,Quoted,Approved,Closed',
            'priority'         => 'nullable|in:Low,Medium,High,Urgent',
            'assessment_notes' => 'nullable|string',
        ]);

        $req = ClientRequest::create($data);

        ActivityLog::record('created', 'ClientRequest', $req->id, "Client request '{$req->title}' created");

        return redirect()->route('crm.requests.show', $req)
            ->with('success', 'Client request created.');
    }

    public function edit(ClientRequest $clientRequest)
    {
        return view('crm.requests.edit', compact('clientRequest'));
    }

    public function update(Request $request, ClientRequest $clientRequest)
    {
        $data = $request->validate([
            'title'            => 'required|string|max:255',
            'description'      => 'nullable|string',
            'status'           => 'required|in:New,InReview,Quoted,Approved,Closed',
            'priority'         => 'nullable|in:Low,Medium,High,Urgent',
            'assessment_notes' => 'nullable|string',
        ]);

        $clientRequest->update($data);

        return redirect()->route('crm.requests.show', $clientRequest)
            ->with('success', 'Request updated.');
    }

    public function destroy(ClientRequest $clientRequest)
    {
        $clientRequest->delete();
        return redirect()->route('crm.requests.index')->with('success', 'Request removed.');
    }

    public function convertToQuote(ClientRequest $clientRequest)
    {
        $quote = Quote::create([
            'client_id'  => $clientRequest->client_id,
            'request_id' => $clientRequest->request_id,
            'user_id'    => auth()->id(),
            'job_title'  => $clientRequest->title,
            'status'     => 'Draft',
            'sub_total'  => 0,
            'total_tax'  => 0,
            'grand_total'=> 0,
            'quote_date' => now(),
        ]);

        $clientRequest->update(['status' => 'Quoted']);

        ActivityLog::record('converted', 'ClientRequest', $clientRequest->id, "Converted to quote {$quote->quote_id}");

        return redirect()->route('crm.quotes.edit', $quote)
            ->with('success', 'Request converted to quote.');
    }
}

