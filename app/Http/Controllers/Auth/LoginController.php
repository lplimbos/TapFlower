<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\LoginLinkMail;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\SignIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Throwable;

/**
 * /entrar: the admin sign-in pages (email + password, then a code by email on new devices),
 * "olvidé mi contraseña", and the one-time links that create or reset a password.
 *
 * Every answer is the same for an unknown email and a wrong password, and attempts are
 * limited per email and per IP (cache-backed RateLimiter).
 */
class LoginController extends Controller
{
    public const EMAIL_ATTEMPTS = 6;     // per email, per 15 minutes
    public const IP_ATTEMPTS = 30;       // per IP, per 15 minutes (whole offices share an IP)
    public const DECAY = 15 * 60;

    public function __construct(private SignIn $signIn) {}

    public function show(Request $request)
    {
        if ($request->user() && $request->session()->has(SignIn::EPOCH)) {
            return redirect()->route('admin.home');
        }
        $this->rememberTheme($request);

        return $this->view($request, 'auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
        ], [], ['email' => 'correo', 'password' => 'contraseña']);

        $email = strtolower(trim($data['email']));
        if ($wait = $this->locked($request, 'login', $email)) {
            return back()->onlyInput('email')->withErrors(['email' => $wait]);
        }

        $user = $this->signIn->checkPassword($email, $data['password']);
        if (! $user) {
            $this->hit($request, 'login', $email);

            return back()->onlyInput('email')->withErrors(['email' => 'Correo o contraseña incorrectos.']);
        }
        $this->clear($request, 'login', $email);

        try {
            $done = $this->signIn->start($request, $user, 'password');
        } catch (Throwable $e) {
            report($e);

            return back()->onlyInput('email')->withErrors(['email' => 'No pudimos enviar el código por correo. Intente de nuevo en unos minutos.']);
        }

        return $done ? redirect()->intended(route('admin.home')) : redirect()->route('login.code');
    }

    public function codeForm(Request $request)
    {
        $user = $this->signIn->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Su código venció. Entre de nuevo.']);
        }

        return $this->view($request, 'auth.code', ['email' => SignIn::maskEmail($user->email), 'minutes' => SignIn::CODE_MINUTES]);
    }

    public function verifyCode(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']], [], ['code' => 'código']);
        if ($wait = $this->locked($request, 'code', '')) {
            return back()->withErrors(['code' => $wait]);
        }

        $result = $this->signIn->verify($request, $data['code'], $request->boolean('trust'));
        if ($result === 'ok') {
            return redirect()->intended(route('admin.home'));
        }
        $this->hit($request, 'code', '');
        if ($result === 'expired') {
            return redirect()->route('login')->withErrors(['email' => 'El código venció o se equivocó demasiadas veces. Entre de nuevo.']);
        }

        return back()->withErrors(['code' => 'Ese código no es correcto. Revise el último correo que le enviamos.']);
    }

    public function resendCode(Request $request)
    {
        if (! $this->signIn->pendingUser($request)) {
            return redirect()->route('login')->withErrors(['email' => 'Su código venció. Entre de nuevo.']);
        }
        try {
            $sent = $this->signIn->resend($request);
        } catch (Throwable $e) {
            report($e);
            $sent = false;
        }

        return $sent
            ? back()->with('status', 'Le enviamos un código nuevo. El anterior ya no sirve.')
            : back()->withErrors(['code' => 'Espere un minuto antes de pedir otro código (máximo '.SignIn::CODE_RESENDS.').']);
    }

    public function forgotForm(Request $request)
    {
        return $this->view($request, 'auth.forgot');
    }

    /** Always the same answer, whether the email has an account or not. */
    public function forgot(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:190']], [], ['email' => 'correo']);
        $email = strtolower(trim($data['email']));
        if ($wait = $this->locked($request, 'forgot', $email, 3)) {
            return back()->onlyInput('email')->withErrors(['email' => $wait]);
        }
        $this->hit($request, 'forgot', $email);

        $user = User::where('email', $email)->where('active', true)->first();
        if ($user) {
            try {
                Mail::to($user->email)->send(new LoginLinkMail($user, $user->issuePasswordLink(reset: true), reset: true));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('login')->with('status', 'Si ese correo tiene una cuenta, le enviamos un enlace para elegir una contraseña nueva. Revise también la carpeta de spam.');
    }

    /** The one-time link: shows the form only. Nothing is used up until the password is saved. */
    public function passwordForm(Request $request, string $token)
    {
        $user = User::findByLoginToken($token);
        if (! $user) {
            return $this->view($request, 'auth.link-expired', [], 410);
        }

        return $this->view($request, 'auth.password', ['user' => $user, 'restaurant' => $user->accessibleRestaurants()->first()]);
    }

    public function setPassword(Request $request, string $token)
    {
        $user = User::findByLoginToken($token);
        if (! $user) {
            return $this->view($request, 'auth.link-expired', [], 410);
        }
        $request->validate([
            'password' => ['required', 'string', 'max:200', 'confirmed', self::passwordRule(), function ($attr, $value, $fail) use ($user) {
                $v = mb_strtolower($value);
                if (str_contains($v, mb_strtolower(strtok($user->email, '@'))) || str_contains($v, 'tapflower') || str_contains($v, 'contrase')) {
                    $fail('Elija una contraseña que no contenga su correo ni palabras obvias.');
                }
            }],
        ], [], ['password' => 'contraseña']);

        $user->forceFill([
            'password' => $request->input('password'),
            'password_set_at' => now(),
            'login_token_hash' => null,
            'login_token_expires_at' => null,
            'auth_epoch' => (int) $user->auth_epoch + 1,   // other sessions and trusted devices end
        ])->save();

        // The link came to their email (or from us in person): that is the second factor here.
        $this->signIn->complete($request, $user, 'link');

        return redirect()->route('admin.home')->with('status', 'Contraseña guardada. Desde ahora entre con su correo y esta contraseña.');
    }

    public function logout(Request $request)
    {
        $theme = $request->session()->get('login.theme');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login', $theme ? ['r' => $theme] : [])->with('status', 'Sesión cerrada.');
    }

    /** At least 10 characters with letters and numbers, not in known leaks (Have I Been Pwned, k-anonymity). */
    public static function passwordRule(): Password
    {
        $rule = Password::min(10)->letters()->numbers();

        return config('tapflower.password_leak_check', true) ? $rule->uncompromised() : $rule;
    }

    /** ?r=tunaazul themes the sign-in pages with that restaurant's colours (its tap page is public anyway). */
    private function rememberTheme(Request $request): void
    {
        $slug = $request->query('r');
        if (is_string($slug) && preg_match('/^[a-z0-9-]{1,60}$/', $slug) && Restaurant::where('slug', $slug)->exists()) {
            $request->session()->put('login.theme', $slug);
        }
    }

    private function view(Request $request, string $name, array $data = [], int $status = 200)
    {
        $restaurant = $data['restaurant'] ?? null;
        if (! $restaurant && ($slug = $request->session()->get('login.theme'))) {
            $restaurant = Restaurant::where('slug', $slug)->first();
        }

        return response()->view($name, [...$data, 'restaurant' => $restaurant], $status);
    }

    private function keys(Request $request, string $what, string $email): array
    {
        $ip = hash('sha256', (string) $request->ip());   // hashed, like everywhere else

        return array_filter([$email !== '' ? "{$what}:e:".hash('sha256', $email) : null, "{$what}:ip:{$ip}"]);
    }

    /** Error text when this email or IP has too many attempts, else null. */
    private function locked(Request $request, string $what, string $email, int $perEmail = self::EMAIL_ATTEMPTS): ?string
    {
        foreach ($this->keys($request, $what, $email) as $key) {
            $max = str_contains($key, ':ip:') ? self::IP_ATTEMPTS : $perEmail;
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $min = (int) ceil(RateLimiter::availableIn($key) / 60);

                return "Demasiados intentos. Espere {$min} ".($min === 1 ? 'minuto' : 'minutos').' y vuelva a intentar.';
            }
        }

        return null;
    }

    private function hit(Request $request, string $what, string $email): void
    {
        foreach ($this->keys($request, $what, $email) as $key) {
            RateLimiter::hit($key, self::DECAY);
        }
    }

    private function clear(Request $request, string $what, string $email): void
    {
        RateLimiter::clear($this->keys($request, $what, $email)[0]);
    }
}
