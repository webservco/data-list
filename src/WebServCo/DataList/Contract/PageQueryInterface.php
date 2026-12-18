<?php

declare(strict_types=1);

namespace WebServCo\DataList\Contract;

use WebServCo\DataList\Model\DataTransfer\ListCriteria;
use WebServCo\DataList\Model\DataTransfer\Pager;

/** @template T of object */
interface PageQueryInterface
{
    public function countMatching(ListCriteria $criteria): int;

    /** @return list<T> */
    public function getPage(ListCriteria $criteria, Pager $pager): array;
}
