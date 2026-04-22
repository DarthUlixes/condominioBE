<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PasswordRecoveryCodeMail;
use App\Models\PasswordRecoveryCode;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ForgotPasswordController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();
        if (! $user) {
            return response()->json([
                'message' => 'Si el correo existe, recibirás un código de recuperación.',
            ]);
        }

        PasswordRecoveryCode::query()->where('email', $user->email)->delete();

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        PasswordRecoveryCode::query()->create([
            'email' => $user->email,
            'code' => $code,
            'expires_at' => now()->addMinutes(30),
        ]);

        Mail::to($user->email)->send(new PasswordRecoveryCodeMail($user->name, $code));

        return response()->json([
            'message' => 'Si el correo existe, recibirás un código de recuperación.',
            'code_valid_minutes' => 30,
        ]);
    }
}
