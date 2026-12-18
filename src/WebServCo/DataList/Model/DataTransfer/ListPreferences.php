<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\DataTransfer;

use InvalidArgumentException;
use WebServCo\Data\Contract\Transfer\DataTransferInterface;
use WebServCo\DataList\Model\Enum\SortDirection;

use function array_unique;
use function count;

final readonly class ListPreferences implements DataTransferInterface
{
    /**
     * @param list<string> $fields Selected fields, in display order.
     * @param array<string,\WebServCo\DataList\Model\Enum\SortDirection> $sort In priority order.
     */
    public function __construct(
        public array $fields,
        public array $sort = [],
        public int $pageSize = 10,
        public ?string $layout = null,
    ) {
        if ($fields === [] || count(array_unique($fields)) !== count($fields)) {
            throw new InvalidArgumentException('Select one or more distinct fields.');
        }

        foreach ($sort as $direction) {
            if (!$direction instanceof SortDirection) {
                throw new InvalidArgumentException('Invalid sort direction.');
            }
        }
    }
}
