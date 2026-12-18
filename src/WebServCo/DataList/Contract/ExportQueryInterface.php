<?php

declare(strict_types=1);

namespace WebServCo\DataList\Contract;

use Traversable;
use WebServCo\DataList\Model\DataTransfer\ListCriteria;

/** @template T of object */
interface ExportQueryInterface
{
    /** @return \Traversable<int,T> All matching records in order, without pagination. */
    public function iterateMatching(ListCriteria $criteria): Traversable;
}
