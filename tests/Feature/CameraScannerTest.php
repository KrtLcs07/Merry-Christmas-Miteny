<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CameraScannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_scan_page_includes_an_explicit_camera_start_control(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.scan'))
            ->assertOk()
            ->assertSee('data-qr-scanner', false)
            ->assertSee('Démarrer la caméra');
    }

    public function test_seller_scan_page_includes_an_explicit_camera_start_control(): void
    {
        $seller = User::factory()->create(['role' => 'vendeur']);

        $this->actingAs($seller)
            ->get(route('seller.sale'))
            ->assertOk()
            ->assertSee('data-qr-scanner', false)
            ->assertSee('Démarrer la caméra');
    }
}
