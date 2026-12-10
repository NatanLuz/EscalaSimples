<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_and_settings_require_authentication_and_share_only_own_account(): void
    {
        $this->get('/empresa')->assertRedirect('/login');
        $this->get('/configuracoes')->assertRedirect('/login');
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->get('/empresa')->assertInertia(fn (Assert $page) => $page->component('Company')->where('auth.company.name', $user->company->name)->where('auth.user.name', $user->name))->assertDontSee($other->email);
        $this->get('/configuracoes')->assertInertia(fn (Assert $page) => $page->component('Settings')->where('auth.user.email', $user->email));
    }

    public function test_web_only_mvp_has_no_print_export_endpoint(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/escalas/imprimir?month=2026-12')->assertNotFound();
    }

    public function test_dashboard_totals_are_scoped_to_the_authenticated_company(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $user->company->employees()->create(['name' => 'Ativo', 'is_active' => true]);
        $user->company->employees()->create(['name' => 'Inativo', 'is_active' => false]);
        $other->company->employees()->create(['name' => 'Outra empresa', 'is_active' => true]);
        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('activeEmployees', 1)->has('recentSchedules', 0));
    }

    public function test_holidays_can_be_filtered_by_year_without_exposing_other_companies(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        foreach ([[$user, 'Data própria'], [$other, 'Data externa']] as [$owner, $name]) {
            $holiday = new Holiday(['name' => $name, 'date' => '2027-03-01', 'type' => 'holiday', 'scope' => 'company', 'is_active' => true]);
            $holiday->company_id = $owner->company_id;
            $holiday->save();
        }
        $this->actingAs($user)->get('/feriados?year=2027')->assertInertia(fn (Assert $page) => $page->where('year', 2027)->where('items.total', 1)->where('items.data.0.name', 'Data própria')->has('national'))->assertDontSee('Data externa');
    }
}
