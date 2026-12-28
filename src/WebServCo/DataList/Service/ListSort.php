<?php

declare(strict_types=1);

namespace WebServCo\DataList\Service;

use InvalidArgumentException;
use WebServCo\DataList\Model\DataTransfer\ListPreferences;
use WebServCo\DataList\Model\DataTransfer\ListState;
use WebServCo\DataList\Model\Enum\SortDirection;

use function array_key_first;

/** Each operation returns a new state based on the original sort order. */
final readonly class ListSort
{
    public function __construct(private ListState $state)
    {
    }

    public function primary(string $key): ListState
    {
        $this->state->definition->getField($key);
        $sort = $this->state->preferences->sort;
        $reverse = array_key_first($sort) === $key && ($sort[$key] ?? null) === SortDirection::Ascending;

        return $this->apply([$key => $reverse ? SortDirection::Descending : SortDirection::Ascending]);
    }

    public function add(string $key, SortDirection $direction): ListState
    {
        $this->state->definition->getField($key);
        $sort = $this->state->preferences->sort;
        if (isset($sort[$key])) {
            throw new InvalidArgumentException('Duplicate sort field.');
        }

        $sort[$key] = $direction;

        return $this->apply($sort);
    }

    public function remove(string $key): ListState
    {
        $sort = $this->state->preferences->sort;
        if (!isset($sort[$key])) {
            throw new InvalidArgumentException('Unknown sort field.');
        }
        unset($sort[$key]);

        return $this->apply($sort);
    }

    public function reverse(string $key): ListState
    {
        $sort = $this->state->preferences->sort;
        $direction = $sort[$key] ?? throw new InvalidArgumentException('Unknown sort field.');
        $sort[$key] = $direction === SortDirection::Ascending
            ? SortDirection::Descending
            : SortDirection::Ascending;

        return $this->apply($sort);
    }

    /** @param array<string,\WebServCo\DataList\Model\Enum\SortDirection> $sort */
    public function apply(array $sort): ListState
    {
        // A unique key can never have ties. Keep it last in an explicit sort.
        $recordKey = $this->state->definition->recordKey;
        if (isset($sort[$recordKey])) {
            $last = $sort[$recordKey];
            unset($sort[$recordKey]);
            $sort[$recordKey] = $last;
        }

        $current = $this->state->preferences;

        return $this->state->withPreferences(
            new ListPreferences($current->fields, $sort, $current->pageSize, $current->layout),
        );
    }
}
