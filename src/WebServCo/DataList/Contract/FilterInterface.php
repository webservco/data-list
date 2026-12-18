<?php

declare(strict_types=1);

namespace WebServCo\DataList\Contract;

use WebServCo\Data\Contract\Transfer\DataTransferInterface;
use WebServCo\DataList\Model\DataTransfer\Field;

interface FilterInterface extends DataTransferInterface
{
    public function matchesField(Field $field): bool;
}
