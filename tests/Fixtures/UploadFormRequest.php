<?php

namespace AndreasElia\PostmanGenerator\Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;

class UploadFormRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => 'required|string',
            'avatar' => 'required|image|max:2048',
        ];
    }
}
