<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function switchRole(Request $request)
    {
        // Валидируем входящие данные
        $request->validate([
            'role' => 'required|in:customer,driver,loader'
        ]);

        $user = $request->user();

        // Проверяем, привязана ли вообще эта роль к пользователю в БД (через pivot-таблицу)
        if (!$user->roles()->where('name', $request->role)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'У вас нет прав для активации этой роли.'
            ], 403);
        }

        // Обновляем активную роль
        $user->update([
            'active_role' => $request->role
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Роль успешно переключена.',
            'active_role' => $user->active_role
        ]);
    }
}
