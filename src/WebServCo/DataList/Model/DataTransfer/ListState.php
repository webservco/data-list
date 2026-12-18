<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\DataTransfer;

use InvalidArgumentException;
use WebServCo\Data\Contract\Transfer\DataTransferInterface;
use WebServCo\DataList\Model\DataTransfer\Filter\TextFilter;

final readonly class ListState implements DataTransferInterface
{
    public private(set) ListPreferences $preferences;

    /**
     * @var array<string,\WebServCo\DataList\Contract\FilterInterface>
     */
    public private(set) array $filters;

    /** @param array<string,\WebServCo\DataList\Contract\FilterInterface> $filters */
    public function __construct(
        public ListDefinition $definition,
        ?ListPreferences $preferences = null,
        public int $page = 1,
        array $filters = [],
    ) {
        if ($page < 1) {
            throw new InvalidArgumentException('Page numbers start at one.');
        }

        $this->preferences = $preferences ?? $definition->defaults;
        $definition->validatePreferences($this->preferences);
        $this->filters = $this->validateFilters($filters);
    }

    public function withPage(int $page): self
    {
        return new self($this->definition, $this->preferences, $page, $this->filters);
    }

    /** @param array<string,\WebServCo\DataList\Contract\FilterInterface> $filters */
    public function withFilters(array $filters): self
    {
        return new self($this->definition, $this->preferences, 1, $filters);
    }

    public function withPreferences(ListPreferences $preferences): self
    {
        $reset = $preferences->pageSize !== $this->preferences->pageSize
            || $preferences->sort !== $this->preferences->sort;

        return new self($this->definition, $preferences, $reset ? 1 : $this->page, $this->filters);
    }

    /**
     * @param array<string,\WebServCo\DataList\Contract\FilterInterface> $filters
     * @return array<string,\WebServCo\DataList\Contract\FilterInterface>
     */
    private function validateFilters(array $filters): array
    {
        foreach ($filters as $key => $filter) {
            $field = $this->definition->getField($key);
            $field->validateFilter($filter);
            if (!($filter instanceof TextFilter) || $filter->text !== '') {
                continue;
            }

            unset($filters[$key]);
        }

        return $filters;
    }
}
