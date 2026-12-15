<?php

namespace Tests\Feature;

use App\Lab\Lab;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Cada vulnerabilidad se prueba en los dos modos:
 *  - vulnerable: el exploit FUNCIONA (prueba que el laboratorio es real);
 *  - fixed: el exploit FALLA (test de regresión de la corrección).
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function mode(string $mode): void
    {
        config(['lab.mode' => $mode]);
    }

    private function as(string $key): static
    {
        return $this->withToken(DatabaseSeeder::TOKENS[$key]);
    }

    private function bare(string $key): string
    {
        return explode('::', DatabaseSeeder::TOKENS[$key], 2)[1];
    }

    public function test_happy_path_each_tenant_sees_only_its_orders_in_both_modes(): void
    {
        foreach (['vulnerable', 'fixed'] as $mode) {
            $this->mode($mode);
            $this->as('alice')->getJson('/api/orders')
                ->assertOk()->assertJsonCount(2)->assertJsonMissing(['customer' => 'Cliente G1']);
        }
    }

    // ---------------------------------------------------------------- V1

    public function test_v1_vulnerable_token_without_prefix_leaks_all_tenants(): void
    {
        $this->mode('vulnerable');
        $this->withToken($this->bare('mallory'))->getJson('/api/orders')
            ->assertOk()->assertJsonCount(5)->assertJsonFragment(['customer' => 'Cliente G1']);
    }

    public function test_v1_vulnerable_foreign_prefix_is_accepted(): void
    {
        $this->mode('vulnerable');
        $this->withToken('globex::'.$this->bare('mallory'))->getJson('/api/orders')
            ->assertOk()->assertJsonFragment(['customer' => 'Cliente G1']);
    }

    public function test_v1_fixed_rejects_both_tricks(): void
    {
        $this->mode('fixed');
        $this->withToken($this->bare('mallory'))->getJson('/api/orders')->assertForbidden();
        $this->withToken('globex::'.$this->bare('mallory'))->getJson('/api/orders')->assertForbidden();
    }

    // ---------------------------------------------------------------- V2

    /** Simula el worker: otro proceso, sin el tenant de la petición HTTP. */
    private function runExportThroughWorker(): int
    {
        config(['queue.default' => 'database']);
        $id = $this->as('mallory')->postJson('/api/exports')->assertAccepted()->json('id');

        Lab::setTenant(null);
        Artisan::call('queue:work', ['--once' => true, '--stop-when-empty' => true, '--tries' => 1]);

        return $id;
    }

    public function test_v2_vulnerable_async_export_contains_other_tenants(): void
    {
        $this->mode('vulnerable');
        $id = $this->runExportThroughWorker();

        $content = $this->as('mallory')->getJson("/api/exports/{$id}")->assertOk()->json('content');
        $this->assertStringContainsString('Cliente G1', $content);
        $this->assertStringContainsString('Cliente A1', $content);
    }

    public function test_v2_fixed_export_only_contains_own_tenant(): void
    {
        $this->mode('fixed');
        $id = $this->runExportThroughWorker();

        $content = $this->as('mallory')->getJson("/api/exports/{$id}")->assertOk()->json('content');
        $this->assertStringContainsString('Cliente E1', $content);
        $this->assertStringNotContainsString('Cliente G1', $content);
        $this->assertStringNotContainsString('Cliente A1', $content);
    }

    // ---------------------------------------------------------------- V3

    public function test_v3_vulnerable_idor_reads_other_tenant_conversation(): void
    {
        $this->mode('vulnerable');
        $this->as('mallory')->getJson('/api/conversations/1/messages')
            ->assertOk()->assertJsonFragment(['customer_phone' => '+52 55 0000 0001']);
    }

    public function test_v3_fixed_idor_returns_404(): void
    {
        $this->mode('fixed');
        $this->as('mallory')->getJson('/api/conversations/1/messages')->assertNotFound();
        $this->as('mallory')->getJson('/api/conversations/2/messages')->assertOk();
    }

    // ---------------------------------------------------------------- V4

    private function malloryCashierId(): int
    {
        return User::where('email', 'mallory_cashier@example.test')->value('id');
    }

    public function test_v4_vulnerable_admin_of_own_tenant_promotes_account_in_victim_tenant(): void
    {
        $this->mode('vulnerable');
        $this->as('mallory')->patchJson('/api/team/role', ['user_id' => $this->malloryCashierId(), 'role' => 'admin'])
            ->assertOk()->assertJson(['role' => 'admin']);

        $this->assertSame('admin', User::find($this->malloryCashierId())->role);
    }

    public function test_v4_fixed_rejects_user_from_other_tenant(): void
    {
        $this->mode('fixed');
        $this->as('mallory')->patchJson('/api/team/role', ['user_id' => $this->malloryCashierId(), 'role' => 'admin'])
            ->assertUnprocessable()->assertJsonValidationErrors('user_id');

        $this->assertSame('cashier', User::find($this->malloryCashierId())->role);
    }

    #[DataProvider('modes')]
    public function test_cashier_cannot_change_roles(string $mode): void
    {
        $this->mode($mode);
        $this->as('mallory_cashier')->patchJson('/api/team/role', ['user_id' => $this->malloryCashierId(), 'role' => 'admin'])
            ->assertForbidden();
    }

    public static function modes(): array
    {
        return [['vulnerable'], ['fixed']];
    }
}
