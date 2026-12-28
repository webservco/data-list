<?php

declare(strict_types=1);

namespace WebServCo\DataList\Service;

use InvalidArgumentException;
use stdClass;
use WebServCo\DataList\Model\DataTransfer\ListDefinition;
use WebServCo\DataList\Model\DataTransfer\ListPreferences;
use WebServCo\DataList\Model\Enum\SortDirection;

use function array_filter;
use function array_is_list;
use function array_keys;
use function is_array;
use function is_int;
use function is_string;
use function json_decode;
use function json_encode;

use const JSON_THROW_ON_ERROR;

/** Preserve field order and sort priorities when saving and restoring preferences. */
final class ListPreferenceCodec
{
    public function encode(ListPreferences $preferences): string
    {
        return json_encode([
            'fields' => $preferences->fields,
            'layout' => $preferences->layout,
            'size' => $preferences->pageSize,
            'sort' => $preferences->sort,
        ], JSON_THROW_ON_ERROR);
    }

    public function decode(string $json, ListDefinition $definition): ListPreferences
    {
        $data = json_decode($json, false, 8, JSON_THROW_ON_ERROR);
        if (!$data instanceof stdClass || !isset($data->size) || !is_int($data->size)) {
            throw new InvalidArgumentException('Missing preferences or invalid page size.');
        }

        $layout = $data->layout ?? null;
        if ($layout !== null && !is_string($layout)) {
            throw new InvalidArgumentException('Invalid layout.');
        }

        $preferences = new ListPreferences(
            $this->selectedFields($data),
            $this->sort($data),
            $data->size,
            $layout,
        );
        $definition->validatePreferences($preferences);

        return $preferences;
    }

    /** @return list<string> */
    private function selectedFields(stdClass $data): array
    {
        if (!isset($data->fields) || !is_array($data->fields)) {
            throw new InvalidArgumentException('Missing fields.');
        }

        $fields = array_filter($data->fields, 'is_string');
        if ($fields !== $data->fields || !array_is_list($fields)) {
            throw new InvalidArgumentException('Expected an ordered list of fields.');
        }

        return $fields;
    }

    /** @return array<string,\WebServCo\DataList\Model\Enum\SortDirection> */
    private function sort(stdClass $data): array
    {
        if (($data->sort ?? null) === []) {
            return [];
        }
        if (!isset($data->sort) || !$data->sort instanceof stdClass) {
            throw new InvalidArgumentException('Missing sort order.');
        }

        return $this->directions($data->sort);
    }

    /** @return array<string,\WebServCo\DataList\Model\Enum\SortDirection> */
    private function directions(stdClass $values): array
    {
        $sort = [];
        foreach (array_keys((array) $values) as $key) {
            if (!is_string($key)) {
                throw new InvalidArgumentException('Invalid sort key.');
            }

            $sort[$key] = match ($values->{$key}) {
                SortDirection::Ascending->value => SortDirection::Ascending,
                SortDirection::Descending->value => SortDirection::Descending,
                default => throw new InvalidArgumentException('Invalid direction.'),
            };
        }

        return $sort;
    }
}
