<?php

namespace App\Http\Requests\Review;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class CreateReviewRequest extends FormRequest
{
    /**
     * Разрешить выполнение запроса всем авторизованным пользователям.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Правила валидации.
     */
    public function rules(): array
    {
        return [
            'order_id' => 'required|integer|exists:orders,id',
            'executor_id' => ['required','integer','exists:users,id',
                function ($attribute, $value, $fail) {
                    $hasDriverRole = DB::table('role_user')
                        ->join('roles', 'role_user.role_id', '=', 'roles.id')
                        ->where('role_user.user_id', $value)
                        ->where('roles.name', 'driver') 
                        ->exists();

                    if (!$hasDriverRole) {
                        $fail('Выбранный исполнитель не является водителем.');
                    }
                },
            ],
            'rating' => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:2000',
            'photos' => 'nullable|array|max:3', 
            'photos.*' => 'required|url', 
        ];
    }

    /**
     * Кастомные сообщения об ошибках валидации.
     */
    public function messages(): array
    {
        return [
            'order_id.required' => 'Идентификатор заказа обязателен для заполнения.',
            'order_id.exists' => 'Указанный заказ не найден в системе.',
            'executor_id.required' => 'Необходимо указать исполнителя.',
            'executor_id.exists' => 'Указанный исполнитель не зарегистрирован.',
            'rating.required' => 'Пожалуйста, выставите оценку от 1 до 5 звёзд.',
            'rating.between' => 'Оценка должна быть целым числом в диапазоне от 1 до 5.',
            'comment.max' => 'Текст отзыва слишком длинный (максимум 2000 символов).',
            'photos.max' => 'Нельзя прикрепить больше 3 фотографий к одному отзыву.',
            'photos.*.url' => ' Ссылка на фотографию имеет некорректный формат.',
        ];
    }

    /**
     * Принудительный возврат JSON при ошибке валидации.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'status' => 'error',
            'message' => 'Ошибка валидации',
            'errors' => $validator->errors(),
        ], 422));
    }
}
