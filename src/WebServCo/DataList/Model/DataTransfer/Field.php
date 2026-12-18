<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\DataTransfer;

use InvalidArgumentException;
use WebServCo\Data\Contract\Transfer\DataTransferInterface;
use WebServCo\DataList\Contract\FilterInterface;
use WebServCo\DataList\Model\Enum\FieldType;
use WebServCo\DataList\Model\Enum\FieldUse;

use function array_unique;
use function count;
use function in_array;

final readonly class Field implements DataTransferInterface
{
    /**
     * @param list<\WebServCo\DataList\Model\Enum\FieldUse> $uses
     * @param list<string> $choices Stable values for an enumeration.
     */
    public function __construct(public FieldType $type, public array $uses, public array $choices = [])
    {
        if (($type === FieldType::Enumeration) !== ($choices !== [])) {
            throw new InvalidArgumentException('Only enumerations take choices and they need at least one.');
        }

        if (in_array('', $choices, true) || count(array_unique($choices)) !== count($choices)) {
            throw new InvalidArgumentException('Choices must be non-empty and distinct.');
        }
    }

    public function allows(FieldUse $use): bool
    {
        return in_array($use, $this->uses, true);
    }

    public function validateFilter(FilterInterface $filter): void
    {
        if (!$this->allows(FieldUse::Filter) || !$filter->matchesField($this)) {
            throw new InvalidArgumentException('Unsupported filter for field.');
        }
    }
}
