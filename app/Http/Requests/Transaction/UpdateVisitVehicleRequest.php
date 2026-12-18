<?php

namespace App\Http\Requests\Transaction;

use App\Enums\VisitVehicleRemark;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVisitVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('visits.manage');
    }

    public function rules(): array
    {
        return [
            'remark' => ['nullable', Rule::enum(VisitVehicleRemark::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
