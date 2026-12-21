<?php

namespace AndreasElia\PostmanGenerator\Processors;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ValueResolver
{
    /**
     * Pick an example value for a field from its validation rules.
     */
    public function resolve(array $rules): mixed
    {
        $rules = collect($rules)
            ->map(fn ($rule) => is_object($rule) ? $this->stringify($rule) : $rule)
            ->filter(fn ($rule) => is_string($rule) && $rule !== '')
            ->map(fn ($rule) => ['name' => strtolower(Str::before($rule, ':')), 'parameters' => Str::after($rule, ':')])
            ->values();

        $names = $rules->pluck('name');

        if ($names->contains('in')) {
            return $this->castNumeric($this->firstOption($rules), $names);
        }

        if ($names->contains('email')) {
            return 'user@example.com';
        }

        if ($names->contains('url') || $names->contains('active_url')) {
            return 'https://example.com';
        }

        if ($names->contains('uuid')) {
            return '00000000-0000-0000-0000-000000000000';
        }

        if ($names->contains('boolean') || $names->contains('accepted')) {
            return true;
        }

        if ($names->contains('declined')) {
            return false;
        }

        if ($names->contains('integer')) {
            return 1;
        }

        if ($names->contains('numeric') || $names->contains('decimal')) {
            return 0;
        }

        if ($names->contains('date_format')) {
            return date($this->firstParameter($rules->firstWhere('name', 'date_format')['parameters']), mktime(0, 0, 0, 1, 1, 2026));
        }

        if ($names->contains('date')) {
            return '2026-01-01';
        }

        if ($names->contains('array')) {
            return [];
        }

        if ($names->contains('string')) {
            return 'string';
        }

        return '';
    }

    /**
     * The first option of an "in" rule, e.g. "draft" for in:draft,published.
     */
    protected function firstOption(Collection $rules): string
    {
        return $this->firstParameter($rules->firstWhere('name', 'in')['parameters']);
    }

    /**
     * Read the first parameter the way the validator does (ValidationRuleParser::parseParameters()),
     * so that quoted values written by Rule::in() and rules taking several formats keep their meaning.
     */
    protected function firstParameter(string $parameters): string
    {
        return (string) (str_getcsv($parameters, escape: '\\')[0] ?? '');
    }

    protected function castNumeric(string $value, Collection $names): mixed
    {
        if ($names->contains('integer') && is_numeric($value)) {
            return (int) $value;
        }

        if ($names->contains('numeric') && is_numeric($value)) {
            return $value + 0;
        }

        return $value;
    }

    /**
     * Rule objects such as Rule::in() are only useful when they can be read back as a rule string.
     */
    protected function stringify(object $rule): string
    {
        return method_exists($rule, '__toString') ? (string) $rule : '';
    }
}
