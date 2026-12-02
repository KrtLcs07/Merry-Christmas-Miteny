<?php

namespace Tests\Feature;

use App\Models\SecurityPassword;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityPasswordConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_mismatched_confirmation_is_rejected_without_saving_any_security_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $slots = $this->validSlots();
        $slots[0]['confirmation'] = 'DifferentConfirmation123!';

        $response = $this->actingAs($admin)->put(route('admin.security.save'), [
            'current_password' => 'password',
            'confirm_replacement' => '1',
            'slots' => $slots,
        ]);

        $response->assertSessionHasErrors([
            'slots.0.confirmation' => 'La confirmation doit correspondre au mot de passe.',
        ]);
        $this->assertDatabaseCount('security_passwords', 0);
    }

    public function test_matching_distinct_passwords_are_hashed_and_saved_for_all_five_slots(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $slots = $this->validSlots();

        $response = $this->actingAs($admin)->put(route('admin.security.save'), [
            'current_password' => 'password',
            'confirm_replacement' => '1',
            'slots' => $slots,
        ]);

        $response->assertRedirect(route('admin.security'));
        $this->assertDatabaseCount('security_passwords', 5);
        foreach ($slots as $index => $slot) {
            $saved = SecurityPassword::where('slot_number', $index + 1)->firstOrFail();
            $this->assertSame($slot['label'], $saved->label);
            $this->assertTrue(Hash::check($slot['password'], $saved->password_hash));
            $this->assertNotSame($slot['password'], $saved->password_hash);
        }
    }

    private function validSlots(): array
    {
        return collect(range(1, 5))
            ->map(fn (int $number): array => [
                'label' => "Responsable {$number}",
                'password' => "SecurityPassword-{$number}!",
                'confirmation' => "SecurityPassword-{$number}!",
            ])
            ->all();
    }
}
