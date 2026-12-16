<?php

namespace App\Http\Requests\Favorite;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ToggleFavoriteDriverRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'driver_id' => $this->route('driverId'),
        ]);
    }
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
            'driver_id' => ['required', 'integer',
                Rule::exists('users', 'id'),
                Rule::notIn([auth()->id()]),
            ],
        ];
    }
    
    /**
     * Кастомные сообщения об ошибках валидации.
     */
    public function messages(): array
    {
        return [
            'driver_id.required' => 'Идентификатор водителя обязателен.',
            'driver_id.exists' => 'Указанный водитель не найден в системе.',
            'driver_id.not_in' => 'Вы не можете добавить самого себя в избранное.',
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
