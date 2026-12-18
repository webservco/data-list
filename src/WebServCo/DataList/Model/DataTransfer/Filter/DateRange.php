<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\DataTransfer\Filter;

use InvalidArgumentException;
use Override;
use WebServCo\DataList\Contract\FilterInterface;
use WebServCo\DataList\Model\DataTransfer\Field;
use WebServCo\DataList\Model\Enum\FieldType;

use function checkdate;
use function preg_match;
use function substr;

final readonly class DateRange implements FilterInterface
{
    public function __construct(public ?string $from = null, public ?string $to = null)
    {
        if ($from === null && $to === null) {
            throw new InvalidArgumentException('A date range needs at least one bound.');
        }

        $this->validateDate($from);
        $this->validateDate($to);

        if ($from !== null && $to !== null && $from > $to) {
            throw new InvalidArgumentException('The start date follows the end date.');
        }
    }

    #[Override]
    public function matchesField(Field $field): bool
    {
        return $field->type === FieldType::Date;
    }

    private function validateDate(?string $date): void
    {
        if ($date === null) {
            return;
        }

        if (
            preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date) !== 1
            || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))
        ) {
            throw new InvalidArgumentException('Expected a calendar date in YYYY-MM-DD format.');
        }
    }
}
