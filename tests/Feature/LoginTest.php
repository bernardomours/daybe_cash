<?php

namespace Tests\Feature;

use App\Livewire\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/entrar');
        $this->get('/entrar')->assertOk()->assertSee('Quem está entrando?');
    }

    public function test_first_access_creates_the_password(): void
    {
        $user = User::factory()->create(['password' => null]);

        Livewire::test(Login::class)
            ->call('choose', $user->id)
            ->set('password', 'segredo123')
            ->set('password_confirmation', 'segredo123')
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->password);
    }

    public function test_first_access_asks_for_the_code_when_one_is_set(): void
    {
        config(['app.setup_code' => 'ABC123']);
        $user = User::factory()->create(['password' => null]);

        $component = Livewire::test(Login::class)
            ->call('choose', $user->id)
            ->assertSee('Código de primeiro acesso')
            ->set('password', 'segredo123')
            ->set('password_confirmation', 'segredo123')
            ->set('code', 'errado')
            ->call('login')
            ->assertHasErrors('code');

        $this->assertNull($user->fresh()->password);

        $component->set('code', 'abc123')->call('login')->assertHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_first_access_is_blocked_in_production_without_a_code(): void
    {
        $this->app['env'] = 'production';
        config(['app.setup_code' => null]);
        $user = User::factory()->create(['password' => null]);

        Livewire::test(Login::class)
            ->call('choose', $user->id)
            ->set('password', 'segredo123')
            ->set('password_confirmation', 'segredo123')
            ->call('login')
            ->assertHasErrors('code');

        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'segredo123']);

        Livewire::test(Login::class)
            ->call('choose', $user->id)
            ->set('password', 'errada')
            ->call('login')
            ->assertHasErrors('password');

        $this->assertGuest();
    }
}
