<?php

namespace Tests\Feature;

use App\Filament\Auth\StaffLogin;
use App\Filament\Public\Auth\PublicLogin;
use App\Filament\Public\Auth\PublicRegister;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class UsernameLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function staff(array $attributes = []): User
    {
        $user = User::factory()->create(['username' => 'jperez', 'email' => 'jperez@capdam.gob.mx', 'password' => 'secreto-123', ...$attributes]);
        $user->assignRole('Técnico');

        return $user;
    }

    public function test_staff_signs_in_with_username(): void
    {
        Filament::setCurrentPanel('admin');
        $user = $this->staff();

        Livewire::test(StaffLogin::class)
            ->fillForm(['username' => 'JPerez', 'password' => 'secreto-123'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_email_still_works_for_users_who_have_one(): void
    {
        Filament::setCurrentPanel('admin');
        $user = $this->staff();

        Livewire::test(StaffLogin::class)
            ->fillForm(['username' => 'jperez@capdam.gob.mx', 'password' => 'secreto-123'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_shows_the_error_on_the_username_field(): void
    {
        Filament::setCurrentPanel('admin');
        $this->staff();

        Livewire::test(StaffLogin::class)
            ->fillForm(['username' => 'jperez', 'password' => 'otra'])
            ->call('authenticate')
            ->assertHasFormErrors(['username']);

        $this->assertGuest();
    }

    public function test_portal_account_cannot_sign_in_to_admin(): void
    {
        Filament::setCurrentPanel('admin');
        User::factory()->create(['username' => 'sandra', 'password' => 'secreto-123']);

        Livewire::test(StaffLogin::class)
            ->fillForm(['username' => 'sandra', 'password' => 'secreto-123'])
            ->call('authenticate')
            ->assertHasFormErrors(['username']);

        $this->assertGuest();
    }

    public function test_reporter_signs_in_to_the_public_panel_with_username(): void
    {
        Filament::setCurrentPanel('public');
        $user = User::factory()->create(['username' => 'sandra', 'email' => null, 'password' => 'secreto-123']);

        Livewire::test(PublicLogin::class)
            ->fillForm(['username' => 'sandra', 'password' => 'secreto-123'])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect('/mis-tickets');

        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_validates_username(): void
    {
        Filament::setCurrentPanel('public');
        User::factory()->create(['username' => 'sandra']);

        // "SANDRA" is the same user as "sandra"; the others break the pattern.
        foreach (['SANDRA', 'con espacio', 'ab', 'josé'] as $bad) {
            Cache::flush(); // Filament limits registration attempts per minute
            Livewire::test(PublicRegister::class)
                ->fillForm(['name' => 'Sandra', 'username' => $bad, 'password' => 'secreto-123', 'passwordConfirmation' => 'secreto-123'])
                ->call('register')
                ->assertHasFormErrors(['username']);
        }
    }

    public function test_staff_creates_users_without_email(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAsRole('Administrador');

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Luis', 'username' => 'lpaz', 'email' => '', 'password' => 'secreto-123', 'roles' => []])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertNull(User::query()->where('username', 'lpaz')->sole()->email);

        // A second user without email doesn't clash on the unique index.
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Ana', 'username' => 'aruiz', 'password' => 'secreto-123', 'roles' => []])
            ->call('create')
            ->assertHasNoFormErrors();
    }
}
