<?php

declare(strict_types=1);

namespace WebServCo\DataList\Service;

use LogicException;
use Override;
use Traversable;
use WebServCo\DataList\Contract\ExportQueryInterface;
use WebServCo\DataList\Contract\ListReaderInterface;
use WebServCo\DataList\Contract\PageQueryInterface;
use WebServCo\DataList\Model\DataTransfer\ListCriteria;
use WebServCo\DataList\Model\DataTransfer\ListPage;
use WebServCo\DataList\Model\DataTransfer\ListState;
use WebServCo\DataList\Model\DataTransfer\Pager;

final class ListReader implements ListReaderInterface
{
    #[Override]
    public function readPage(PageQueryInterface $query, ListState $state): ListPage
    {
        $criteria = new ListCriteria($state);
        $pager = new Pager($state->page, $state->preferences->pageSize, $query->countMatching($criteria));

        return new ListPage($pager, $pager->total === 0 ? [] : $query->getPage($criteria, $pager));
    }

    #[Override]
    public function readExport(ExportQueryInterface $query, ListState $state): Traversable
    {
        $criteria = new ListCriteria($state);
        if ($criteria->exportFields === []) {
            throw new LogicException('No fields are available for export.');
        }

        return $query->iterateMatching($criteria);
    }
}
