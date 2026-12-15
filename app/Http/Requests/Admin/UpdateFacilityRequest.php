<?php

namespace App\Http\Requests\Admin;

class UpdateFacilityRequest extends StoreFacilityRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['image'] = ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:10240'];

        return $rules;
    }
}
