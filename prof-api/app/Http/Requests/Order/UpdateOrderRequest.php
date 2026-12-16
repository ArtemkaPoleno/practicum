<?php

namespace App\Http\Requests\Order;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateOrderRequest extends FormRequest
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
            'status' => 'required|string|in:searching,offered,assigned,in_progress,completed,cancelled,paid',
            'vehicle_id' => 'nullable|integer|exists:vehicles,id',
            'offer_price_rub' => 'nullable|numeric|min:0',
            'offer_duration_minutes' => 'nullable|integer|min:0',
        ];
    }

    /**
     * Кастомные сообщения об ошибок валидации.
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Статус заказа обязателен.',
            'status.string'   => 'Статус заказа должен быть строкой.',
            'status.in' => 'Недопустимый статус заказа. Доступны: searching, offered, assigned, in_progress, completed, cancelled.',
            'vehicle_id.integer' => 'ID техники должен быть целым числом.',
            'vehicle_id.exists' => 'Указанная техника не найдена.',
            'offer_price_rub.numeric' => 'Цена предложения должна быть числом.',
            'offer_price_rub.min' => 'Цена предложения не может быть меньше 0.',
            'offer_duration_minutes.integer' => 'Время в минутах должно быть целым числом.',
            'offer_duration_minutes.min' => 'Время в минутах не может быть меньше 0.',
        ];
    }

    /**
     * Принудительный возврат JSON при ошибке валидации.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'status'  => 'error',
            'message' => 'Ошибка валидации данных при обновлении заказа',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
