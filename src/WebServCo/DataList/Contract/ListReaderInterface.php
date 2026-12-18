<?php

declare(strict_types=1);

namespace WebServCo\DataList\Contract;

use Traversable;
use WebServCo\DataList\Model\DataTransfer\ListPage;
use WebServCo\DataList\Model\DataTransfer\ListState;

interface ListReaderInterface
{
    /**
     * @template T of object
     * @param \WebServCo\DataList\Contract\PageQueryInterface<T> $query
     * @return \WebServCo\DataList\Model\DataTransfer\ListPage<T>
     */
    public function readPage(PageQueryInterface $query, ListState $state): ListPage;

    /**
     * @template T of object
     * @param \WebServCo\DataList\Contract\ExportQueryInterface<T> $query
     * @return \Traversable<int,T>
     */
    public function readExport(ExportQueryInterface $query, ListState $state): Traversable;
}
