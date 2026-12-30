<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Concerns\HasPerPageSelector;
use App\Models\BusinessService;
use Illuminate\Http\Request;

class BusinessServiceController extends Controller
{
    use HasPerPageSelector;

    /** The price list behind quotes, invoices and the website's contact form. */
    public function index(Request $request)
    {
        $all = BusinessService::orderBy('category')->orderBy('name')->get();
        $in = [
            ''      => fn ($s) => true,
            'on'    => fn ($s) => $s->is_active,
            'price' => fn ($s) => $s->is_active && (float) $s->unit_price <= 0,
            'off'   => fn ($s) => ! $s->is_active,
        ];
        $status = isset($in[$request->get('status')]) ? (string) $request->get('status') : '';
        $find = mb_strtolower(trim((string) $request->get('q')));
        $list = $all->filter($in[$status])->when($find !== '', fn ($c) => $c->filter(fn ($s) => str_contains(mb_strtolower("{$s->name} {$s->category} {$s->description}"), $find)));

        return view('crm.services.index', [
            'services' => $this->pageOf($list->values(), $request),
            'status'   => $status,
            'counts'   => array_map(fn ($f) => $all->filter($f)->count(), $in),
            'groups'   => $all->where('is_active', true)->groupBy(fn ($s) => $s->category ?: 'Other')->map->count()->sortDesc(),
        ]);
    }

    public function create()
    {
        return view('crm.services.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'category'    => 'nullable|string|max:100',
            'unit_type'   => 'required|string|max:50',
            'unit_price'  => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'is_active'   => 'boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        BusinessService::create($data);

        return redirect()->route('crm.services.index')->with('success', 'Service added.');
    }

    public function edit(BusinessService $service)
    {
        return view('crm.services.edit', compact('service'));
    }

    public function update(Request $request, BusinessService $service)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'category'    => 'nullable|string|max:100',
            'unit_type'   => 'required|string|max:50',
            'unit_price'  => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'is_active'   => 'boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $service->update($data);

        return redirect()->route('crm.services.index')->with('success', 'Changes saved.');
    }

    public function destroy(BusinessService $service)
    {
        $service->delete();
        return back()->with('success', 'Service deleted.');
    }
}
