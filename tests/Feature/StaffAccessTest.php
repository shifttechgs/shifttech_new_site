<?php

namespace Tests\Feature;

use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StaffAccessTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, bool $on = true): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => $on]);
    }

    private function member(User $u): TeamMember
    {
        return TeamMember::create(['user_id' => $u->id, 'role' => $u->isSuperAdmin() ? 'Admin' : $u->role, 'is_active' => $u->is_active, 'business_id' => 'ST-001']);
    }

    private function form(User $u, array $over = []): array
    {
        return $over + ['name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'is_active' => '1'];
    }

    public function test_only_admins_reach_users_and_team(): void
    {
        Mail::fake();
        $other = $this->user('Support');
        $m = $this->member($other);
        $new = ['name' => 'N', 'email' => 'n@example.test', 'password' => 'long-enough', 'password_confirmation' => 'long-enough', 'role' => 'Admin'];

        foreach (['SalesRep', 'Technician', 'Engineer', 'Accountant', 'Support'] as $role) {
            $me = $this->user($role);
            $mine = $this->member($me);
            $this->actingAs($me);
            foreach (['/luminii/users', '/luminii/users/create', "/luminii/users/{$me->id}", "/luminii/users/{$me->id}/edit", '/luminii/team', '/luminii/team/create', "/luminii/team/{$mine->id}/edit",
                '/useluminii/users', '/useluminii/users/create', "/useluminii/users/{$me->id}/edit", '/useluminii/team-members', "/useluminii/team-members/{$mine->id}/edit"] as $url) {
                $this->assertSame(403, $this->get($url)->status(), "$role $url");
            }
            $this->post('/luminii/users', $new)->assertForbidden();
            $this->put("/luminii/users/{$me->id}", $this->form($me, ['role' => 'Admin']))->assertForbidden();
            $this->delete("/luminii/users/{$other->id}")->assertForbidden();
            $this->post('/luminii/team', $new)->assertForbidden();
            $this->put("/luminii/team/{$mine->id}", ['role' => 'Admin', 'is_active' => 1])->assertForbidden();
            $this->delete("/luminii/team/{$m->id}")->assertForbidden();
            $this->post("/luminii/team/{$m->id}/invite")->assertForbidden();
            $this->get('/luminii')->assertOk()->assertDontSee(route('crm.team.index'));
            $this->assertSame($role, $me->fresh()->role);
        }
        $this->assertTrue($other->fresh()->is_active);
        $this->assertDatabaseMissing('users', ['email' => 'n@example.test']);
        Mail::assertNothingOutgoing();
    }

    public function test_only_admins_change_the_business_and_bank_details(): void
    {
        $data = ['business_name' => 'ShiftTech', 'email' => 'b@example.test', 'bank_account_number' => '111'];
        $this->actingAs($this->user('Admin'))->post('/luminii/settings', $data)->assertSessionHas('success');
        $this->get('/luminii/settings')->assertOk();
        $this->get('/useluminii/business-settings')->assertOk();

        foreach (['SalesRep', 'Technician', 'Engineer', 'Accountant', 'Support'] as $role) {
            $this->actingAs($this->user($role));
            $this->get('/luminii/settings')->assertForbidden();
            $this->post('/luminii/settings', ['bank_account_number' => '999'] + $data)->assertForbidden();
            $this->get('/useluminii/business-settings')->assertForbidden();
            $this->get('/luminii')->assertOk()->assertDontSee(route('crm.settings'));
        }
        $this->assertSame('111', \App\Models\BusinessSetup::first()->bank_account_number);
    }

    public function test_an_admin_manages_staff_but_not_super_admins(): void
    {
        Mail::fake();
        $boss = $this->user('SuperAdmin');
        $bm = $this->member($boss);
        $staff = $this->user('Support');
        $this->actingAs($this->user('Admin'));

        foreach (['/luminii/users', '/luminii/team', "/luminii/users/{$staff->id}/edit", '/useluminii/users', '/useluminii/team-members', "/useluminii/users/{$staff->id}/edit"] as $url) {
            $this->assertSame(200, $this->get($url)->status(), $url);
        }
        $this->get('/luminii')->assertSee(route('crm.team.index'));
        $this->put("/luminii/users/{$staff->id}", $this->form($staff, ['role' => 'SuperAdmin']))->assertSessionHasErrors('role');
        $this->put("/luminii/users/{$staff->id}", $this->form($staff, ['role' => 'Engineer']))->assertSessionHasNoErrors();
        $this->assertSame('Engineer', $staff->fresh()->role);

        foreach (["/luminii/users/{$boss->id}/edit", "/luminii/team/{$bm->id}/edit", "/useluminii/users/{$boss->id}/edit"] as $url) {
            $this->assertSame(403, $this->get($url)->status(), $url);
        }
        $this->put("/luminii/users/{$boss->id}", $this->form($boss, ['email' => 'mine@example.test']))->assertForbidden();
        $this->delete("/luminii/users/{$boss->id}")->assertForbidden();
        $this->put("/luminii/team/{$bm->id}", ['role' => 'Support'])->assertForbidden();
        $this->post("/luminii/team/{$bm->id}/invite")->assertForbidden();
        $this->assertSame('SuperAdmin', $boss->fresh()->role);
        Mail::assertNothingOutgoing();
    }

    public function test_nobody_changes_their_own_role_or_access(): void
    {
        $me = $this->user('SuperAdmin');
        $m = $this->member($me);
        $this->actingAs($me)->get("/luminii/users/{$me->id}/edit")->assertOk()->assertDontSee('name="role"', false);
        $this->get("/luminii/team/{$m->id}/edit")->assertOk()->assertDontSee('name="role"', false);
        $this->put("/luminii/users/{$me->id}", ['name' => 'New name', 'email' => $me->email, 'role' => 'Support'])->assertSessionHasNoErrors();
        $this->put("/luminii/team/{$m->id}", ['role' => 'Support', 'job_title' => 'Founder'])->assertSessionHasNoErrors();
        $this->delete("/luminii/users/{$me->id}")->assertForbidden();
        $this->delete("/luminii/team/{$m->id}")->assertForbidden();
        $me->refresh();
        $this->assertSame(['New name', 'SuperAdmin', true], [$me->name, $me->role, $me->is_active]);
        $this->assertSame('Founder', $m->fresh()->job_title);
    }

    public function test_signing_in_is_recorded(): void
    {
        $u = $this->user('Admin');
        auth()->login($u);
        $this->assertNotNull($u->fresh()->last_login_at);
    }

    public function test_switching_someone_off_signs_them_out_and_shows_on_both_pages(): void
    {
        $staff = $this->user('Engineer');
        $m = $this->member($staff);
        $this->actingAs($this->user('Admin'))->delete("/luminii/users/{$staff->id}")->assertSessionHas('success');
        $this->assertFalse($m->fresh()->is_active);
        $this->actingAs($staff->fresh())->get('/luminii')->assertRedirect('/useluminii/login');
        $this->assertGuest();
    }
}
