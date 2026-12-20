<?php

namespace AndreasElia\PostmanGenerator\Processors;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\File;

class BodyModeResolver
{
    /** @var string[] */
    protected array $fileRules = ['file', 'image', 'mimes', 'mimetypes', 'extensions', 'dimensions'];

    /**
     * Pick a body mode for a set of rules: formdata when a file is expected,
     * json when the rules contain nested fields, otherwise urlencoded.
     */
    public function resolve(Collection|array $rules): string
    {
        $rules = collect($rules);

        if ($rules->contains(fn ($fieldRules) => $this->isFile($fieldRules))) {
            return 'formdata';
        }

        if ($rules->keys()->contains(fn ($field) => str_contains((string) $field, '.'))) {
            return 'json';
        }

        return 'urlencoded';
    }

    /**
     * Whether the rules of a field expect an uploaded file.
     */
    public function isFile(mixed $fieldRules): bool
    {
        return collect(Arr::wrap($fieldRules))->contains(function ($rule) {
            if ($rule instanceof File || $rule instanceof Dimensions) {
                return true;
            }

            return is_string($rule) && in_array(strtolower(Str::before($rule, ':')), $this->fileRules, true);
        });
    }
}
