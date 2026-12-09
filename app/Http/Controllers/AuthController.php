<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function registerForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => mb_strtolower(trim($email))]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'bail', 'required', 'string', 'min:8', 'max:72', 'confirmed',
                function (string $attribute, string $value, \Closure $fail): void {
                    if (strlen($value) > 72) {
                        $fail('Құпиясөз UTF-8 форматында 72 байттан аспауы керек.');
                    }
                },
            ],
        ], [
            'name.required' => 'Атыңызды енгізіңіз.',
            'email.email' => 'Дұрыс email енгізіңіз.',
            'email.unique' => 'Бұл email тіркелген. Кіру бетін ашыңыз.',
            'password.min' => 'Құпиясөз кемінде 8 таңбадан тұруы керек.',
            'password.confirmed' => 'Құпиясөздер бірдей болуы керек.',
        ]);
        try {
            $user = User::create($data);
        } catch (QueryException $exception) {
            if (!in_array((string) $exception->getCode(), ['23000', '23505'], true)) {
                throw $exception;
            }
            throw ValidationException::withMessages(['email' => 'Бұл email тіркелген. Кіру бетін ашыңыз.']);
        }
        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('account')->with('flash', [
            'message' => 'RIGLAB аккаунтыңыз дайын.', 'type' => 'success',
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => mb_strtolower(trim($email))]);
        }
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Email немесе құпиясөз қате.']);
        }
        $request->session()->regenerate();
        return redirect()->intended(route('account'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
