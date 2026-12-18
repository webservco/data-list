<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\DataTransfer;

use InvalidArgumentException;
use WebServCo\Data\Contract\Transfer\DataTransferInterface;

use function array_unique;
use function array_values;
use function intdiv;
use function max;
use function min;

final readonly class Pager implements DataTransferInterface
{
    public private(set) int $page;
    public private(set) int $pageCount;
    public private(set) int $offset;
    public private(set) int $first;
    public private(set) int $last;

    public function __construct(int $requestedPage, public int $pageSize, public int $total)
    {
        if ($requestedPage < 1 || $pageSize < 1 || $total < 0) {
            throw new InvalidArgumentException('Expected a positive page and size and a non-negative total.');
        }

        $this->pageCount = $total === 0
            ? 0
            : intdiv($total - 1, $pageSize) + 1;
        $this->page = min($requestedPage, max(1, $this->pageCount));
        // Clamp before multiplication so even the last offset fits in an integer.
        $this->offset = (int) (($this->page - 1) * $this->pageSize);
        $this->first = $total === 0
            ? 0
            : $this->offset + 1;
        $this->last = $this->page >= $this->pageCount
            ? $total
            : $this->offset + $pageSize;
    }

    /** @return list<int> First, neighbours, current and last. No links for zero or one page. */
    public function getPageNumbers(): array
    {
        if ($this->pageCount <= 1) {
            return [];
        }

        $pages = [
            1,
            max(1, $this->page - 1),
            $this->page,
            $this->page < $this->pageCount ? $this->page + 1 : $this->page,
            $this->pageCount,
        ];

        return array_values(array_unique($pages));
    }
}
