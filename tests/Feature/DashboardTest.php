<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_renders_database_metrics_and_weekly_sales(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Codes générés')
            ->assertSee('Évolution des ventes · 7 jours');
    }

    public function test_seller_dashboard_renders_personal_sales_panel(): void
    {
        $seller = User::factory()->create(['role' => 'vendeur']);

        $this->actingAs($seller)
            ->get(route('seller.dashboard'))
            ->assertOk()
            ->assertSee('Bonjour, '.$seller->name)
            ->assertSee('Vendre un code');
    }

    public function test_active_seller_can_sign_in(): void
    {
        $seller = User::factory()->create(['role' => 'vendeur']);

        $this->post(route('login.store'), [
            'username' => $seller->username,
            'password' => 'password',
        ])->assertRedirect(route('seller.dashboard'));
    }
}
