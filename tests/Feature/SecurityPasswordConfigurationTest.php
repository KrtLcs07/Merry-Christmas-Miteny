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

    public function test_duplicate_passwords_are_rejected_without_saving_any_security_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $slots = $this->validSlots();
        $slots[0]['password'] = $slots[1]['password'];
        $slots[0]['confirmation'] = $slots[1]['password'];

        $response = $this->actingAs($admin)->put(route('admin.security.save'), [
            'current_password' => 'password',
            'confirm_replacement' => '1',
            'slots' => $slots,
        ]);

        $response->assertSessionHasErrors('slots');
        $this->assertDatabaseCount('security_passwords', 0);
    }

    public function test_mismatched_confirmations_are_rejected_without_saving_any_security_password(): void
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

    public function test_distinct_passwords_with_confirmations_are_hashed_and_saved_for_all_three_slots(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $slots = $this->validSlots();

        $response = $this->actingAs($admin)->put(route('admin.security.save'), [
            'current_password' => 'password',
            'confirm_replacement' => '1',
            'slots' => $slots,
        ]);

        $response->assertRedirect(route('admin.security'));
        $this->assertDatabaseCount('security_passwords', 3);
        foreach ($slots as $index => $slot) {
            $saved = SecurityPassword::where('slot_number', $index + 1)->firstOrFail();
            $this->assertSame($slot['label'], $saved->label);
            $this->assertTrue(Hash::check($slot['password'], $saved->password_hash));
            $this->assertNotSame($slot['password'], $saved->password_hash);
        }
    }

    public function test_saving_three_secrets_removes_legacy_slots_above_three(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        foreach (range(1, 5) as $slotNumber) {
            SecurityPassword::create([
                'slot_number' => $slotNumber,
                'label' => "Responsable {$slotNumber}",
                'password_hash' => Hash::make("OldSecurityPassword-{$slotNumber}!"),
                'configured_at' => now(),
            ]);
        }

        $this->actingAs($admin)->put(route('admin.security.save'), [
            'current_password' => 'password',
            'confirm_replacement' => '1',
            'slots' => $this->validSlots(),
        ])->assertRedirect(route('admin.security'));

        $this->assertDatabaseCount('security_passwords', 3);
        $this->assertDatabaseMissing('security_passwords', ['slot_number' => 4]);
        $this->assertDatabaseMissing('security_passwords', ['slot_number' => 5]);
    }

    private function validSlots(): array
    {
        return collect(range(1, 3))
            ->map(fn (int $number): array => [
                'label' => "Responsable {$number}",
                'password' => "SecurityPassword-{$number}!",
                'confirmation' => "SecurityPassword-{$number}!",
            ])
            ->all();
    }
}
