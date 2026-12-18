<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\DataList\Service;

use Override;
use Traversable;
use WebServCo\DataList\Contract\ExportQueryInterface;
use WebServCo\DataList\Contract\PageQueryInterface;
use WebServCo\DataList\Model\DataTransfer\ListCriteria;
use WebServCo\DataList\Model\DataTransfer\Pager;

use function array_slice;
use function count;

/**
 * Records the criteria passed to each query. The fixture supplies the ordered matches.
 *
 * @implements \WebServCo\DataList\Contract\PageQueryInterface<\Tests\Unit\WebServCo\DataList\Service\SampleRecord>
 * @implements \WebServCo\DataList\Contract\ExportQueryInterface<\Tests\Unit\WebServCo\DataList\Service\SampleRecord>
 */
final class SampleQuery implements PageQueryInterface, ExportQueryInterface
{
    public private(set) ?ListCriteria $countCriteria = null;
    public private(set) ?ListCriteria $pageCriteria = null;
    public private(set) ?ListCriteria $exportCriteria = null;

    /** @param list<\Tests\Unit\WebServCo\DataList\Service\SampleRecord> $matches */
    public function __construct(private readonly array $matches)
    {
    }

    #[Override]
    public function countMatching(ListCriteria $criteria): int
    {
        $this->countCriteria = $criteria;

        return count($this->matches);
    }

    #[Override]
    public function getPage(ListCriteria $criteria, Pager $pager): array
    {
        $this->pageCriteria = $criteria;

        return array_slice($this->matches, $pager->offset, $pager->pageSize);
    }

    #[Override]
    public function iterateMatching(ListCriteria $criteria): Traversable
    {
        $this->exportCriteria = $criteria;

        yield from $this->matches;
    }
}
