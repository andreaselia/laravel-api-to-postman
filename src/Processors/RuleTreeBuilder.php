<?php

namespace AndreasElia\PostmanGenerator\Processors;

use Illuminate\Support\Arr;

class RuleTreeBuilder
{
    /**
     * Build a tree from dot-notated rule keys.
     *
     * Every node holds the rules declared for its path and its children, so a parent
     * such as "items" keeps both its own rules and the "items.*.price" child no matter
     * which of the two is declared first.
     *
     * @return array{rules: array, children: array}
     */
    public function build(array $rules): array
    {
        $tree = $this->node();

        foreach ($rules as $field => $fieldRules) {
            $node = &$tree;

            foreach (explode('.', (string) $field) as $segment) {
                if (! isset($node['children'][$segment])) {
                    $node['children'][$segment] = $this->node();
                }

                $node = &$node['children'][$segment];
            }

            $node['rules'] = Arr::wrap($fieldRules);

            unset($node);
        }

        return $tree;
    }

    protected function node(): array
    {
        return ['rules' => [], 'children' => []];
    }
}
