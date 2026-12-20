<?php

namespace AndreasElia\PostmanGenerator\Processors;

class RequestSchemaBuilder
{
    private RuleTreeBuilder $treeBuilder;

    private ValueResolver $valueResolver;

    public function __construct(?RuleTreeBuilder $treeBuilder = null, ?ValueResolver $valueResolver = null)
    {
        $this->treeBuilder = $treeBuilder ?? new RuleTreeBuilder;
        $this->valueResolver = $valueResolver ?? new ValueResolver;
    }

    /**
     * Build an example JSON body from validation rules.
     *
     * Nested fields (user.name) become objects, wildcard fields (items.*.price) become
     * arrays holding a single example item, and leaves receive a value based on their
     * rules. Values in $values, keyed by dot-notated field name, take precedence.
     */
    public function build(array $rules, array $values = []): array
    {
        $tree = $this->treeBuilder->build($rules);

        return $this->resolveChildren($tree['children'], $values, '');
    }

    protected function resolveChildren(array $children, array $values, string $prefix): array
    {
        $result = [];

        foreach ($children as $key => $node) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;

            $result[$key] = $this->resolveNode($node, $values, $path);
        }

        return $result;
    }

    protected function resolveNode(array $node, array $values, string $path): mixed
    {
        if (array_key_exists($path, $values)) {
            return $values[$path];
        }

        if (isset($node['children']['*'])) {
            return [$this->resolveNode($node['children']['*'], $values, $path.'.*')];
        }

        if ($node['children'] !== []) {
            return $this->resolveChildren($node['children'], $values, $path);
        }

        return $this->valueResolver->resolve($node['rules']);
    }
}
