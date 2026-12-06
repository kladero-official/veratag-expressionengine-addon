<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Serving;

use VeraTag\ExpressionEngine\Domain\{JsonList, JsonObject, Placement};

final readonly class PlacementResolver
{
    public function resolve(Placement $placement, ResolvedLanguage $language): ?JsonObject
    {
        if (trim($placement->name) === '' || trim($placement->schemaName) === '' || trim($placement->schemaVersion) === '') {
            return null;
        }
        $params = $placement->rawParams;
        foreach ($placement->slotBindings as $path => $slot) {
            if (!isset($language->slots[$slot]) || trim($language->slots[$slot]) === '') {
                return null;
            }
            $parts = explode('.', $path);
            if (in_array('', $parts, true) || count($parts) > 32) {
                return null;
            }
            $updated = $this->set($params, $parts, $language->slots[$slot]);
            if (!$updated instanceof JsonObject) {
                return null;
            }
            $params = $updated;
        }
        return new JsonObject([
            'placementName' => $placement->name,
            'placementConfigSchema' => new JsonObject(['schemaName' => $placement->schemaName, 'schemaVersion' => $placement->schemaVersion]),
            'params' => $this->repairObjects($params),
        ]);
    }

    private function repairObjects(JsonObject $object): JsonObject
    {
        $fields = [];
        foreach ($object->fields as $key => $value) {
            if (
                $value instanceof JsonList && $value->values === [] && in_array($key, [
                'content', 'compositionAccessibility', 'compositionAppearance', 'compositionBehaviour', 'compositionPlacement',
                ], true)
            ) {
                $fields[$key] = new JsonObject([]);
            } else {
                $fields[$key] = $this->repairNested($value);
            }
        }
        return new JsonObject($fields);
    }

    private function repairNested(JsonObject|JsonList|string|int|float|bool|null $value): JsonObject|JsonList|string|int|float|bool|null
    {
        if ($value instanceof JsonObject) {
            return $this->repairObjects($value);
        }
        if ($value instanceof JsonList) {
            return new JsonList(array_map($this->repairNested(...), $value->values));
        }
        return $value;
    }

    /** @param list<string> $parts */
    private function set(JsonObject|JsonList $container, array $parts, string $value): JsonObject|JsonList|null
    {
        $key = array_shift($parts);
        if ($key === null) {
            return null;
        }
        if ($container instanceof JsonList) {
            if (preg_match('/\A(?:0|[1-9][0-9]{0,8})\z/D', $key) !== 1) {
                return null;
            }
            $index = (int) $key;
            $items = $container->values;
            if ($index > count($items)) {
                return null;
            }
            $child = $items[$index] ?? null;
            $updated = $parts === [] ? $value : $this->set($this->nested($child), $parts, $value);
            if ($updated === null) {
                return null;
            }
            $items[$index] = $updated;
            return new JsonList(array_values($items));
        }
        $updated = $parts === [] ? $value : $this->set($this->nested($container->fields[$key] ?? null), $parts, $value);
        return $updated === null ? null : $container->with($key, $updated);
    }

    private function nested(JsonObject|JsonList|string|int|float|bool|null $value): JsonObject|JsonList
    {
        return $value instanceof JsonObject || $value instanceof JsonList ? $value : new JsonObject([]);
    }
}
