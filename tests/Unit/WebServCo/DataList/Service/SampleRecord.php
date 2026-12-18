<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\DataList\Service;

final readonly class SampleRecord
{
    public function __construct(public int $id, public string $name)
    {
    }
}
