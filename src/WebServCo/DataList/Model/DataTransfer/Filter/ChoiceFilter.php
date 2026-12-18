<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\DataTransfer\Filter;

use Override;
use WebServCo\DataList\Contract\FilterInterface;
use WebServCo\DataList\Model\DataTransfer\Field;
use WebServCo\DataList\Model\Enum\FieldType;

use function in_array;
use function is_bool;

final readonly class ChoiceFilter implements FilterInterface
{
    public function __construct(public bool|string $value)
    {
    }

    #[Override]
    public function matchesField(Field $field): bool
    {
        return match ($field->type) {
            FieldType::Boolean => is_bool($this->value),
            FieldType::Enumeration => in_array($this->value, $field->choices, true),
            default => false,
        };
    }
}
