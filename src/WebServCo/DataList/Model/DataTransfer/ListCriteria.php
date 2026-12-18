<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\DataTransfer;

use WebServCo\Data\Contract\Transfer\DataTransferInterface;
use WebServCo\DataList\Model\Enum\FieldUse;
use WebServCo\DataList\Model\Enum\ListCapability;
use WebServCo\DataList\Model\Enum\SortDirection;

use function array_keys;
use function array_unique;
use function array_values;

/** The same ordered, filtered set for counting, paging and export. */
final readonly class ListCriteria implements DataTransferInterface
{
    /**
     * @var array<string,\WebServCo\DataList\Contract\FilterInterface>
     */
    public private(set) array $filters;

    /**
     * @var array<string,\WebServCo\DataList\Model\Enum\SortDirection>
     */
    public private(set) array $sort;

    /**
     * @var list<string>
     */
    public private(set) array $requiredFields;

    /**
     * @var list<string>
     */
    public private(set) array $exportFields;

    public function __construct(ListState $state)
    {
        $definition = $state->definition;
        $preferences = $state->preferences;
        $this->filters = $state->filters;
        $this->sort = $preferences->sort + [$definition->recordKey => SortDirection::Ascending];

        $required = $preferences->fields;
        foreach ($definition->layouts as $layout => $fields) {
            // Until the user chooses, the application may render different layouts at different screen sizes.
            if ($preferences->layout !== null && $preferences->layout !== $layout) {
                continue;
            }

            $required = [...$required, ...$fields];
        }

        $this->requiredFields = array_values(array_unique([
            ...$required,
            ...array_keys($this->filters),
            ...array_keys($this->sort),
        ]));
        $this->exportFields = $this->getExportFields($state);
    }

    /** @return list<string> */
    private function getExportFields(ListState $state): array
    {
        if (!$state->definition->allows(ListCapability::Export)) {
            return [];
        }

        $keys = [];
        foreach ($state->preferences->fields as $key) {
            if (!$state->definition->getField($key)->allows(FieldUse::Export)) {
                continue;
            }

            $keys[] = $key;
        }

        return $keys;
    }
}
