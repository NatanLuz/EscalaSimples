<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SchedulePrintTest extends TestCase
{
    use RefreshDatabase;

    private function save(User $user, string $month, array $employees): void
    {
        $this->actingAs($user)->post('/minhas-escalas', [
            'month' => $month,
            'revision' => 0,
            'operation_id' => (string) Str::ulid(),
            'model' => 'custom',
            'days_off' => [],
            'employees' => $employees,
        ])->assertRedirect();
    }

    public function test_print_requires_authentication_and_saved_month(): void
    {
        $this->get('/escalas/imprimir?month=2026-04')->assertRedirect('/login');
        $user = User::factory()->create();

        $this->actingAs($user)->get('/escalas/imprimir?month=2026-04')->assertNotFound();
        $this->get('/escalas/imprimir?month=2026-13')->assertSessionHasErrors('month');
    }

    public function test_print_renders_saved_month_and_is_tenant_isolated(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $employee = $user->company->employees()->create(['name' => 'Pessoa fictícia', 'is_active' => true]);
        $this->save($user, '2026-04', [[
            'id' => $employee->public_id,
            'name' => $employee->name,
            'days' => array_fill(0, 30, 'work'),
        ]]);

        $response = $this->get('/escalas/imprimir?month=2026-04');
        $response->assertOk()->assertSee('Pessoa fictícia')->assertSee('04/2026')
            ->assertSee('Imprimir / salvar como PDF')->assertDontSee('Pessoa externa');
        $this->assertContains('private', $response->headers->getCacheControlDirective('private') === true ? ['private'] : []);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));

        $this->actingAs($other)->get('/escalas/imprimir?month=2026-04')->assertNotFound();
    }

    public function test_print_paginates_large_saved_month_into_small_rendered_batches(): void
    {
        $user = User::factory()->create();
        $employees = [];
        for ($i = 0; $i < 105; $i++) {
            $employee = $user->company->employees()->create(['name' => sprintf('Pessoa %03d', $i), 'is_active' => true]);
            $employees[] = ['id' => $employee->public_id, 'name' => $employee->name, 'days' => array_fill(0, 29, 'off')];
        }
        $this->save($user, '2028-02', $employees);

        $this->get('/escalas/imprimir?month=2028-02&page=1')->assertOk()
            ->assertSee('Pessoa 000')->assertSee('Pessoa 099')->assertDontSee('Pessoa 100');
        $this->get('/escalas/imprimir?month=2028-02&page=2')->assertOk()
            ->assertSee('Pessoa 100')->assertSee('Pessoa 104')->assertDontSee('Pessoa 099');
        $this->get('/escalas/imprimir?month=2028-02&page=3')->assertNotFound();
    }

    public function test_print_escapes_employee_names(): void
    {
        $user = User::factory()->create();
        $this->save($user, '2026-04', [[
            'id' => null,
            'name' => '<script>alert(1)</script>',
            'days' => array_fill(0, 30, 'off'),
        ]]);

        $this->get('/escalas/imprimir?month=2026-04')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
