<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\Enum;

enum FieldUse
{
    case Select;
    case Sort;
    case Filter;
    case Export;
}
