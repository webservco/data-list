<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\Enum;

enum TextMatch: string
{
    case Contains = 'contains';
    case StartsWith = 'startsWith';
    case Exact = 'exact';
}
