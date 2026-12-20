<?php

namespace AndreasElia\PostmanGenerator\Processors;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use ReflectionParameter;

class FormDataProcessor
{
    /**
     * Collect the validation rules of the FormRequest injected into the route action,
     * keyed by field name. Pipe-delimited rule strings are split into arrays so that
     * every consumer receives either an array of rules or a single rule object.
     */
    public function process($reflectionMethod): Collection
    {
        $rules = collect();

        /** @var ReflectionParameter $rulesParameter */
        $rulesParameter = collect($reflectionMethod->getParameters())
            ->first(function ($value) {
                $value = $value->getType();

                return $value && is_subclass_of($value->getName(), FormRequest::class);
            });

        if ($rulesParameter) {
            /** @var FormRequest $class */
            $class = new ($rulesParameter->getType()->getName());

            $classRules = method_exists($class, 'rules') ? $class->rules() : [];

            foreach ($classRules as $fieldName => $rule) {
                if (is_string($rule)) {
                    $rule = preg_split('/\s*\|\s*/', $rule, -1, PREG_SPLIT_NO_EMPTY);
                }

                $rules->put($fieldName, $rule);

                if (is_array($rule) && in_array('confirmed', $rule, true)) {
                    $rules->put($fieldName.'_confirmation', $rule);
                }
            }
        }

        return $rules;
    }
}
