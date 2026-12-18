<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\DataTransfer\Filter;

use Override;
use WebServCo\DataList\Contract\FilterInterface;
use WebServCo\DataList\Model\DataTransfer\Field;
use WebServCo\DataList\Model\Enum\FieldType;
use WebServCo\DataList\Model\Enum\TextMatch;

use function trim;

final readonly class TextFilter implements FilterInterface
{
    public private(set) string $text;

    public function __construct(string $text, public TextMatch $mode = TextMatch::Contains)
    {
        $this->text = trim($text);
    }

    #[Override]
    public function matchesField(Field $field): bool
    {
        return $field->type === FieldType::Text;
    }
}
