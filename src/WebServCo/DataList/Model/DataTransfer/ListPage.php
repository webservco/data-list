<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\DataTransfer;

use WebServCo\Data\Contract\Transfer\DataTransferInterface;

/** @template T of object */
final readonly class ListPage implements DataTransferInterface
{
    /** @param list<T> $records */
    public function __construct(public Pager $pager, public array $records)
    {
    }
}
