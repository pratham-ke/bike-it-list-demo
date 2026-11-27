<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CalculateRouteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'origin_longitude' => ['required', 'numeric', 'between:-180,180'],
            'origin_latitude' => ['required', 'numeric', 'between:-90,90'],
            'destination_longitude' => ['required', 'numeric', 'between:-180,180'],
            'destination_latitude' => ['required', 'numeric', 'between:-90,90'],
            'waypoints' => ['sometimes', 'array', 'max:8'],
            'waypoints.*.longitude' => ['required_with:waypoints', 'numeric', 'between:-180,180'],
            'waypoints.*.latitude' => ['required_with:waypoints', 'numeric', 'between:-90,90'],
            'avoid' => ['sometimes', 'array', 'max:5'],
            'avoid.*' => ['string', 'in:highway,toll,ferry'],
            'alternatives' => ['sometimes', 'boolean'],
        ];
    }
}
