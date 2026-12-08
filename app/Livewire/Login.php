<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::guest')]
#[Title('Entrar')]
class Login extends Component
{
    #[Locked]
    public ?int $userId = null;

    public string $password = '';

    public string $password_confirmation = '';

    /** Código pedido no primeiro acesso quando o site está na internet. */
    public string $code = '';

    public function choose(int $userId): void
    {
        $this->userId = User::findOrFail($userId)->id;
        $this->reset('password', 'password_confirmation', 'code');
        $this->resetValidation();
    }

    public function back(): void
    {
        $this->reset();
        $this->resetValidation();
    }

    public function login(): void
    {
        $user = User::findOrFail($this->userId);
        $throttleKey = "login:{$user->id}|".request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages(['password' => 'Muitas tentativas. Espere um minuto.']);
        }

        if ($user->password === null) {
            $this->validate(['password' => 'required|string|min:8|confirmed']);

            if ($this->needsSetupCode() && ! $this->setupCodeMatches()) {
                RateLimiter::hit($throttleKey);

                throw ValidationException::withMessages(['code' => 'Código incorreto.']);
            }

            $user->forceFill(['password' => $this->password])->save();
            Auth::login($user, remember: true);
        } else {
            $this->validate(['password' => 'required|string']);

            if (! Auth::attempt(['id' => $user->id, 'password' => $this->password], remember: true)) {
                RateLimiter::hit($throttleKey);

                throw ValidationException::withMessages(['password' => 'Senha incorreta.']);
            }
        }

        RateLimiter::clear($throttleKey);
        session()->regenerate();

        $this->redirectIntended(route('dashboard'));
    }

    private function needsSetupCode(): bool
    {
        return filled(config('app.setup_code')) || app()->isProduction();
    }

    /** Sem código configurado, o primeiro acesso fica bloqueado em produção. */
    private function setupCodeMatches(): bool
    {
        $expected = mb_strtoupper((string) config('app.setup_code'));

        return $expected !== '' && hash_equals($expected, mb_strtoupper(trim($this->code)));
    }

    public function render()
    {
        return view('livewire.login', [
            'users' => User::orderBy('id')->get(),
            'user' => $this->userId ? User::find($this->userId) : null,
            'needsSetupCode' => $this->needsSetupCode(),
        ]);
    }
}
