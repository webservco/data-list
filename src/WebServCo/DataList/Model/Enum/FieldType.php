<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\Enum;

enum FieldType
{
    case Text;
    case Number;
    case Date;
    case Boolean;
    case Enumeration;
}
