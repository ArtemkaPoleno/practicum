<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\RegisterUserRequest;
use App\Http\Requests\User\LoginUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Requests\User\DeleteUserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserController extends Controller
{
    public function __construct(protected UserService $userService)
    {
    }

    public function register(RegisterUserRequest $request): JsonResponse
    {   
        $validated = $request->validated();
        $user = $this->userService->register($validated);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Пользователь успешно создан!',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ], 201);
    }

    public function login(LoginUserRequest $request): JsonResponse
    {   
        $validated = $request->validated();
        $user = User::where('phone', $validated['phone'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Неверный номер телефона или пароль.',
            ], 401);
        }

        $user->tokens()->delete();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Вы успешно вошли в систему!',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user->load(['roles:id,name', 'driverLicense']),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {   
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Вы успешно вышли из системы.',
        ], 200);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load([
            'roles:id,name',
            'driverLicense',
            'driverState',
            'vehicles.modeTransport',
            'favoriteDrivers:id,surname,name,patronymic',
        ]);

        return response()->json([
            'status' => 'success',
            'user' => $user,
        ], 200);
    }

    public function update(UpdateUserRequest $request): JsonResponse
    {   
        $validated = $request->validated();
        $user = $this->userService->update($request->user(), $validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Профиль успешно обновлен!',
            'user' => $user,
        ], 200);
    }

    public function destroy(DeleteUserRequest $request): JsonResponse|\Illuminate\Http\Response
    {   
        try {
            $this->userService->delete($request->user(), $request->password);
            return response()->noContent();
        } catch (RuntimeException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
