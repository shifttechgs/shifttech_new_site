<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The leads list: who to start with, the stage links and search. */
class LeadsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $u = User::factory()->create();
        $u->forceFill(['role' => 'Admin', 'is_active' => true, 'business_id' => 'ST-001'])->save();
        $this->actingAs($u);
    }

    private function lead(string $name, string $status, string $priority, int $days): Lead
    {
        return Lead::withoutEvents(function () use ($name, $status, $priority, $days) {
            $lead = Lead::create(['lead_id' => 'LEA-' . strtoupper(substr(md5($name), 0, 8)), 'name' => $name, 'email' => 'x@example.test', 'source' => 'website', 'message' => 'Test', 'status' => $status, 'priority' => $priority]);
            $lead->forceFill(['created_at' => now()->subDays($days)])->save();

            return $lead;
        });
    }

    public function test_an_empty_list_says_what_to_do(): void
    {
        $this->get(route('crm.leads.index'))->assertOk()->assertSee('No open leads right now.')->assertSee('add a call or referral');
    }

    public function test_it_names_the_new_lead_to_start_with_and_how_long_leads_have_waited(): void
    {
        $this->lead('Quoted Example', 'Proposal Sent', 'Urgent', 9);
        $this->lead('Older Example', 'New', 'Normal', 4);
        $this->lead('Urgent Example', 'New', 'Urgent', 1);

        $this->get(route('crm.leads.index'))->assertOk()
            ->assertSee('2 leads are waiting for a first reply.')->assertSee('The longest has waited 4 days.')
            ->assertSee('Start with Urgent Example: call immediately.');
    }

    public function test_stage_links_and_search_narrow_the_list(): void
    {
        $this->lead('Alpha Example', 'Contacted', 'Normal', 1);
        $this->lead('Beta Example', 'Closed', 'Normal', 1);

        $this->get(route('crm.leads.index'))->assertSee('Alpha Example')->assertDontSee('Beta Example')->assertSee('Every new lead has had a reply.');
        $this->get(route('crm.leads.index', ['status' => 'Closed']))->assertSee('Beta Example');
        $this->get(route('crm.leads.index', ['q' => 'Nobody']))->assertSee('No leads match.');
    }

    public function test_the_lead_page_says_what_to_do_and_saves_changes(): void
    {
        $lead = $this->lead('Gamma Example', 'New', 'Normal', 5);
        $this->get(route('crm.leads.show', $lead))->assertOk()->assertSee('Their first reply is overdue.')->assertSee('Convert to client');

        $this->patch(route('crm.leads.update', $lead), ['status' => 'Proposal Sent', 'priority' => 'High', 'admin_notes' => 'Called'])->assertSessionHasNoErrors();
        $this->assertSame('Proposal Sent', $lead->fresh()->status);

        foreach (['Converted' => 'They’re a client now.', 'Closed' => 'This lead is closed.'] as $status => $text) {
            Lead::withoutEvents(fn () => $lead->update(['status' => $status]));
            $this->get(route('crm.leads.show', $lead))->assertOk()->assertSee($text);
        }
    }

    public function test_the_form_adds_a_lead_and_explains_a_mistake(): void
    {
        $this->get(route('crm.leads.create'))->assertOk()->assertSee('Reply within two days.');
        $this->from(route('crm.leads.create'))->followingRedirects()
            ->post(route('crm.leads.store'), ['name' => 'Delta Example', 'email' => 'not-an-email', 'source' => 'call', 'priority' => 'Urgent'])
            ->assertSee('valid email')->assertSee('Call them immediately.');
        $this->post(route('crm.leads.store'), ['name' => 'Delta Example', 'phone' => '0820000000', 'source' => 'call', 'priority' => 'High'])->assertSessionHasNoErrors();
        $this->assertSame('New', Lead::where('name', 'Delta Example')->value('status'));
    }
}
