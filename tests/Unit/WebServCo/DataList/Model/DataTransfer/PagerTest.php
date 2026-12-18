<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\DataList\Model\DataTransfer;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use WebServCo\DataList\Model\DataTransfer\Pager;

use function intdiv;

use const PHP_INT_MAX;

#[CoversClass(Pager::class)]
final class PagerTest extends TestCase
{
    /** @param list<int> $links */
    #[TestWith([0, 5, 1, 0, 0, 0, []])]
    #[TestWith([10, 1, 1, 1, 1, 10, []])]
    #[TestWith([11, 1, 1, 2, 1, 10, [1, 2]])]
    #[TestWith([30, 2, 2, 3, 11, 20, [1, 2, 3]])]
    #[TestWith([31, 99, 4, 4, 31, 31, [1, 3, 4]])]
    #[TestWith([30000, 50, 50, 3000, 491, 500, [1, 49, 50, 51, 3000]])]
    public function testRangeAndBoundedPageLinks(
        int $total,
        int $requested,
        int $page,
        int $count,
        int $first,
        int $last,
        array $links,
    ): void {
        $pager = new Pager($requested, 10, $total);
        self::assertSame($total, $pager->total);
        self::assertSame(10, $pager->pageSize);
        self::assertSame($page, $pager->page);
        self::assertSame($count, $pager->pageCount);
        self::assertSame(($page - 1) * 10, $pager->offset);
        self::assertSame($first, $pager->first);
        self::assertSame($last, $pager->last);
        self::assertSame($links, $pager->getPageNumbers());
    }

    public function testLargeCountsStayWithinIntegerRange(): void
    {
        $pager = new Pager(PHP_INT_MAX, 100, PHP_INT_MAX);
        self::assertSame(intdiv(PHP_INT_MAX, 100) * 100, $pager->offset);
        self::assertSame(PHP_INT_MAX, $pager->last);

        $pager = new Pager(PHP_INT_MAX, 1, PHP_INT_MAX);
        self::assertSame([1, PHP_INT_MAX - 1, PHP_INT_MAX], $pager->getPageNumbers());
    }

    #[TestWith([0, 10, 1])]
    #[TestWith([1, 0, 1])]
    #[TestWith([1, 10, -1])]
    public function testInvalidPaginationIsRejected(int $page, int $size, int $total): void
    {
        $this->expectException(InvalidArgumentException::class);
        $pager = new Pager($page, $size, $total);
        self::fail('Accepted invalid pagination on page ' . (string) $pager->page);
    }
}
