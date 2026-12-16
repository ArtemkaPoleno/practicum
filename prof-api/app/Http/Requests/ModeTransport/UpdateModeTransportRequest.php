<?php

namespace App\Http\Requests\ModeTransport;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateModeTransportRequest extends FormRequest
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
        // Получаем ID транспорта из параметров маршрута (например, /api/mode-transports/{id})
        $modeId = $this->route('id');

        return [
            // Игнорируем текущий ID при проверке уникальности имени
            'name' => [
                'sometimes',
                'string',
                Rule::unique('mode_transports', 'name')->ignore($modeId),
            ],
            'characteristics' => 'nullable|array',

            // Блок прайс-листа становится необязательным при обновлении (sometimes)
            'price_list' => 'sometimes|array',
            
            // Игнорируем существующую запись прайс-листа, которая принадлежит данному транспорту
            'price_list.category' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('price_lists', 'category')->ignore($modeId, 'mode_transport_id'),
            ],
            'price_list.name' => 'sometimes|string|max:255',
            'price_list.price_per_km' => 'nullable|numeric|min:0',
            'price_list.price_per_minute' => 'nullable|numeric|min:0',
            'price_list.min_time_minutes' => 'nullable|integer|min:0',
            'price_list.billing_mode' => 'nullable|string|in:distance,time,distance_or_time,fixed',
            'price_list.urban_coefficient' => 'nullable|numeric|min:0',
            'price_list.suburban_coefficient' => 'nullable|numeric|min:0',
            'price_list.peak_coefficient' => 'nullable|numeric|min:0',
            'price_list.landing_price' => 'nullable|numeric|min:0',
            'price_list.minimal_price' => 'nullable|numeric|min:0',
        ];
    }

    /**
     * Кастомные сообщения об ошибках валидации.
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Такой вид техники уже существует.',
            
            'price_list.array' => 'Данные прайс-листа должны быть массивом.',
            'price_list.category.unique' => 'Такая категория прайс-листа уже используется.',
            
            'price_list.price_per_km.numeric' => 'Цена за километр должна быть числом.',
            'price_list.price_per_km.min' => 'Цена за километр не может быть меньше 0.',
            'price_list.price_per_minute.numeric' => 'Цена за минуту должна быть числом.',
            'price_list.price_per_minute.min' => 'Цена за минуту не может быть меньше 0.',
            'price_list.min_time_minutes.integer' => 'Минимальное время должно быть целым числом минут.',
            'price_list.min_time_minutes.min' => 'Минимальное время не может быть меньше 0.',
            'price_list.billing_mode.in' => 'Режим тарификации должен быть одним из: distance, time, distance_or_time, fixed.',
            'price_list.urban_coefficient.numeric' => 'Городской коэффициент должен быть числом.',
            'price_list.urban_coefficient.min' => 'Городской коэффициент не может быть меньше 0.',
            'price_list.suburban_coefficient.numeric' => 'Загородный коэффициент должен быть числом.',
            'price_list.suburban_coefficient.min' => 'Загородный коэффициент не может быть меньше 0.',
            'price_list.peak_coefficient.numeric' => 'Пиковый коэффициент должен быть числом.',
            'price_list.peak_coefficient.min' => 'Пиковый коэффициент не может быть меньше 0.',
            
            'price_list.landing_price.numeric' => 'Цена подачи/посадки должна быть числом.',
            'price_list.landing_price.min' => 'Цена подачи/посадки не может быть меньше 0.',
            
            'price_list.minimal_price.numeric' => 'Минимальная стоимость поездки должна быть числом.',
            'price_list.minimal_price.min' => 'Минимальная стоимость поездки не может быть меньше 0.',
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
