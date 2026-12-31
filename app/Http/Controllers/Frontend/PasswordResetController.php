<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('frontend.auth.forgot-password');
    }

    /**
     * Email a reset link. The answer is the same whether or not the email has an account,
     * so the form cannot be used to find out who is registered.
     */
    public function email(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_THROTTLED) {
            return response()->json([
                'status' => false,
                'errors' => ['email' => ['Please wait a minute before asking for another link.']],
            ], 429);
        }

        return response()->json([
            'status' => true,
            'message' => 'If an account exists for that email, a password reset link is on its way. Please check your inbox.',
        ]);
    }

    public function reset(Request $request, string $token): View
    {
        return view('frontend.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [
            'password.confirmed' => 'Password confirmation does not match.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'status' => false,
                'errors' => ['email' => ['This reset link is invalid or has expired. Please ask for a new one.']],
            ], 422);
        }

        session()->flash('status', 'Your password was reset. You can sign in with your new password.');

        return response()->json([
            'status' => true,
            'message' => 'Your password was reset.',
            'redirect' => route('login'),
        ]);
    }
}
