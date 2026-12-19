<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('vehicle-types.edit');
    }

    public function rules(): array
    {
        $vehicleTypeId = $this->route('vehicle_type')?->id;

        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('vehicle_types', 'code')->ignore($vehicleTypeId)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ];
    }
}
