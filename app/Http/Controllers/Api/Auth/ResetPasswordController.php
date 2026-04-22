<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\PasswordRecoveryCode;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ResetPasswordController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $record = PasswordRecoveryCode::query()
            ->where('email', $data['email'])
            ->where('code', $data['code'])
            ->first();

        if (! $record || $record->expires_at->isPast()) {
            return response()->json([
                'message' => 'Código inválido o expirado.',
            ], 422);
        }

        $user = User::query()->where('email', $data['email'])->firstOrFail();
        $user->update(['password' => Hash::make($data['password'])]);
        $user->tokens()->delete();

        PasswordRecoveryCode::query()->where('email', $data['email'])->delete();

        return response()->json([
            'message' => 'Contraseña restablecida. Inicia sesión con la nueva contraseña.',
        ]);
    }
}
