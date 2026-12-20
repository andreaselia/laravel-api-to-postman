<?php

namespace AndreasElia\PostmanGenerator\Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\In;

class NestedFormRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'user' => 'required|array',
            'user.name' => 'required|string|max:255',
            'user.email' => 'required|email',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity' => ['required', 'integer'],
            // Declared after its children on purpose, the parent rules must not clobber them.
            'items' => 'required|array',
            'tags.*' => 'string',
            'status' => ['required', new In(['draft', 'published'])],
            'published_at' => 'nullable|date',
            'active' => 'boolean',
        ];
    }
}
