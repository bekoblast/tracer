<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForcePasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_flagged_user_is_redirected_to_set_password(): void
    {
        $user = User::factory()->create([
            'role' => Role::Operator,
            'is_active' => true,
            'must_reset_password' => true,
        ]);

        $this->actingAs($user)
            ->get('/admin')
            ->assertRedirect('/admin/set-password');
    }

    public function test_flagged_user_can_open_the_set_password_page(): void
    {
        $user = User::factory()->create([
            'role' => Role::Operator,
            'is_active' => true,
            'must_reset_password' => true,
        ]);

        $this->actingAs($user)
            ->get('/admin/set-password')
            ->assertOk();
    }

    public function test_unflagged_user_reaches_the_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => Role::Admin,
            'is_active' => true,
            'must_reset_password' => false,
        ]);

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk();
    }

    public function test_setting_a_new_password_clears_the_flag(): void
    {
        $user = User::factory()->create([
            'role' => Role::Operator,
            'is_active' => true,
            'must_reset_password' => true,
        ]);

        $this->actingAs($user);

        \Livewire\Livewire::test(\App\Filament\Pages\SetPassword::class)
            ->fillForm([
                'password' => 'brand-new-pass',
                'password_confirmation' => 'brand-new-pass',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();
        $this->assertFalse($user->must_reset_password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('brand-new-pass', $user->password));
    }
}
