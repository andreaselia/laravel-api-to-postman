<?php

namespace AndreasElia\PostmanGenerator\Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExampleValuesFormRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'starts_on' => ['required', 'date_format:Y-m-d,d/m/Y'],
            'starts_at' => ['required', 'date_format:Y-m-d H:i:s'],
            'size' => ['required', Rule::in(['small,medium', 'large'])],
            'nickname' => ['required', Rule::in(['say "hi"', 'bye'])],
            'status' => ['required', 'in:draft,published'],
        ];
    }
}
