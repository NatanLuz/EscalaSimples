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
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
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
    public function test_full_print_includes_all_105_employees_in_a_single_document(): void
    {
        $user = User::factory()->create();
        $rows = [];
        for ($i = 0; $i < 105; $i++) {
            $employee = $user->company->employees()->create(['name' => sprintf('Pessoa %03d', $i), 'is_active' => true]);
            $rows[] = ['id' => $employee->public_id, 'name' => $employee->name, 'days' => array_fill(0, 31, 'work')];
        }

        $this->save($user, '2026-12', $rows);
        $this->get('/escalas/imprimir?month=2026-12')->assertOk()
            ->assertSee('Pessoa 000')
            ->assertSee('Pessoa 104')
            ->assertSee('Folha 5 de 5')
            ->assertDontSee('Próximo lote');
    }


    public function test_print_performance_for_50_and_100_employees(): void
    {
        foreach ([50, 100] as $count) {
            $user = User::factory()->create();
            $rows = [];
            for ($i = 0; $i < $count; $i++) {
                $employee = $user->company->employees()->create([
                    'name' => sprintf('Benchmark %03d', $i),
                    'is_active' => true,
                ]);
                $rows[] = [
                    'id' => $employee->public_id,
                    'name' => $employee->name,
                    'days' => array_fill(0, 30, 'work'),
                ];
            }

            $this->save($user, '2026-04', $rows);
            $started = microtime(true);
            $memoryBefore = memory_get_usage(true);
            $response = $this->get('/escalas/imprimir?month=2026-04');
            $elapsed = microtime(true) - $started;
            $additionalMemory = max(0, memory_get_peak_usage(true) - $memoryBefore);

            $response->assertOk()
                ->assertSee('Benchmark 000')
                ->assertSee(sprintf('Benchmark %03d', $count - 1));

            fwrite(STDERR, sprintf(
                "PDF PRINT %d: %.3f s; additional peak %.2f MiB; HTML %d bytes\n",
                $count,
                $elapsed,
                $additionalMemory / 1048576,
                strlen($response->getContent())
            ));
            $this->assertLessThan(15, $elapsed);
            $this->assertLessThan(134217728, $additionalMemory);
        }
    }

    public function test_full_print_of_700_employees_has_bounded_server_cost(): void
    {
        $user = User::factory()->create();
        $rows = [];
        for ($i = 0; $i < 700; $i++) {
            $employee = $user->company->employees()->create([
                'name' => sprintf('Pessoa Teste %03d', $i),
                'is_active' => true,
            ]);
            $rows[] = [
                'id' => $employee->public_id,
                'name' => $employee->name,
                'days' => array_fill(0, 31, $i % 2 === 0 ? 'work' : 'off'),
            ];
        }

        $this->save($user, '2027-01', $rows);
        $started = microtime(true);
        $memoryBefore = memory_get_usage(true);
        $response = $this->get('/escalas/imprimir?month=2027-01');
        $elapsed = microtime(true) - $started;
        $additionalMemory = memory_get_peak_usage(true) - $memoryBefore;
        $response->assertOk()->assertSee('Pessoa Teste 000')
            ->assertSee('Pessoa Teste 699')->assertSee('Folha 30 de 30');

        fwrite(STDERR, sprintf(
            "PDF PRINT 700: %.3f s; additional peak %.2f MiB; HTML %d bytes\n",
            $elapsed,
            $additionalMemory / 1048576,
            strlen($response->getContent())
        ));

        $this->assertLessThan(15, $elapsed);
        $this->assertLessThan(134217728, $additionalMemory);

        if (getenv('SCHEDULE_PRINT_FIXTURE') === '1') {
            file_put_contents(
                storage_path('framework/testing/schedule-print-700.html'),
                $response->getContent()
            );
        }
    }
}
