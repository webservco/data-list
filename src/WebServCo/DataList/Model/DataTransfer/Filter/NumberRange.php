<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\DataTransfer\Filter;

use InvalidArgumentException;
use Override;
use WebServCo\DataList\Contract\FilterInterface;
use WebServCo\DataList\Model\DataTransfer\Field;
use WebServCo\DataList\Model\Enum\FieldType;

use function is_finite;

final readonly class NumberRange implements FilterInterface
{
    public function __construct(public float|int|null $minimum = null, public float|int|null $maximum = null)
    {
        if ($minimum === null && $maximum === null) {
            throw new InvalidArgumentException('A number range needs at least one bound.');
        }

        $this->validateBound($minimum);
        $this->validateBound($maximum);

        if ($minimum !== null && $maximum !== null && $minimum > $maximum) {
            throw new InvalidArgumentException('The minimum exceeds the maximum.');
        }
    }

    #[Override]
    public function matchesField(Field $field): bool
    {
        return $field->type === FieldType::Number;
    }

    private function validateBound(float|int|null $value): void
    {
        if ($value !== null && !is_finite($value)) {
            throw new InvalidArgumentException('Number range bounds must be finite.');
        }
    }
}
