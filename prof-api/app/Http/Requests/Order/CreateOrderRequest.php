<?php

namespace App\Http\Requests\Order;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class CreateOrderRequest extends FormRequest
{
    /**
     * Разрешить выполнение запроса
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Правила валидации
     */
    public function rules(): array
    {
        return [
            'cargo_name'     => 'required|string|max:255',
            'mode_transport_id' => 'required|integer|exists:mode_transports,id',
            'cargo_type'     => 'nullable|string|in:consolidated,non_consolidated',
            'single_location' => 'nullable|boolean',
            
            // Адреса текстом теперь просто обязательные строки для заполнения карточки заказа
            'route_from'     => 'required|string|max:255',
            'route_to'       => 'required_without:single_location|string|max:255',
            
            // Координаты делаем ЖЕСТКО обязательными для работы OSRM навигатора
            'route_from_lat' => 'required|numeric|between:-90,90',
            'route_from_lng' => 'required|numeric|between:-180,180',
            'route_to_lat'   => 'required_without:single_location|numeric|between:-90,90',
            'route_to_lng'   => 'required_without:single_location|numeric|between:-180,180',
            'fleet_unit_id'  => 'nullable|integer|exists:fleet_units,id',
            'loaders_count'  => 'nullable|integer|min:0|max:10',
            'loader_service' => 'nullable|string|in:office,home,load,unload',
            'pricing_zone'   => 'nullable|string|in:city,out_of_city',
            'time_segment'   => 'nullable|string|in:normal,peak',
        ];
    }

    /**
     * Сообщения об ошибках
     */
    public function messages(): array
    {
        return [
            'cargo_name.required'     => 'Укажите название груза',
            'cargo_name.max'          => 'Название груза не должно превышать 255 символов',
            'mode_transport_id.required' => 'Выберите вид техники',
            'mode_transport_id.integer' => 'ID вида техники должен быть целым числом',
            'mode_transport_id.exists' => 'Выбранный вид техники не существует',
            'route_from.required'     => 'Укажите адрес точки отправления',
            'route_to.required_without' => 'Укажите адрес точки назначения или отметьте работу в одной точке.',
            
            // Добавили понятные сообщения для обязательных координат
            'route_from_lat.required' => 'Передайте широту точки отправления.',
            'route_from_lng.required' => 'Передайте долготу точки отправления.',
            'route_to_lat.required_without'   => 'Передайте широту точки назначения или отметьте работу в одной точке.',
            'route_to_lng.required_without'   => 'Передайте долготу точки назначения или отметьте работу в одной точке.',
            'route_from_lat.between'  => 'Широта точки отправления должна быть от -90 до 90.',
            'route_from_lng.between'  => 'Долгота точки отправления должна быть от -180 до 180.',
            'route_to_lat.between'    => 'Широта точки назначения должна быть от -90 до 90.',
            'route_to_lng.between'    => 'Долгота точки назначения должна быть от -180 до 180.',
            'cargo_type.in'          => 'Тип груза должен быть одним из: consolidated, non_consolidated.',
            'single_location.boolean' => 'Флаг работы в одной точке должен быть true или false.',
            'pricing_zone.in'         => 'Тип зоны должен быть одним из: city, out_of_city.',
            'time_segment.in'         => 'Тип временного сегмента должен быть одним из: normal, peak.',
        ];
    }

    /**
     * Принудительный возврат JSON при ошибке валидации
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'status'  => 'error',
            'message' => 'Ошибка валидации',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
