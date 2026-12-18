<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\Enum;

enum SortDirection: string
{
    case Ascending = 'asc';
    case Descending = 'desc';
}
