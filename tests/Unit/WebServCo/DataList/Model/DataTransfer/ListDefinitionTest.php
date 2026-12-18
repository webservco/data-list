<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\DataList\Model\DataTransfer;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use WebServCo\DataList\Model\DataTransfer\Field;
use WebServCo\DataList\Model\DataTransfer\ListDefinition;
use WebServCo\DataList\Model\DataTransfer\ListPreferences;
use WebServCo\DataList\Model\Enum\FieldType;
use WebServCo\DataList\Model\Enum\FieldUse;
use WebServCo\DataList\Model\Enum\SortDirection;

#[CoversClass(ListDefinition::class)]
#[CoversClass(ListPreferences::class)]
#[UsesClass(Field::class)]
final class ListDefinitionTest extends TestCase
{
    /** @param list<string> $keys */
    #[TestWith([[]])]
    #[TestWith([['name', 'name']])]
    #[TestWith([['missing']])]
    #[TestWith([['id']])]
    public function testInvalidDefaultSelection(array $keys): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->createDefinition(new ListPreferences($keys));
    }

    /** @param array<string,list<string>> $layouts */
    #[TestWith([[]])]
    #[TestWith([['' => ['name']]])]
    #[TestWith([['summary' => ['unknown']]])]
    public function testInvalidLayoutDefinition(array $layouts): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->createDefinition(new ListPreferences(['name']), $layouts);
    }

    public function testDefaultLayoutMustBeAvailable(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->createDefinition(new ListPreferences(['name'], layout: 'unknown'));
    }

    public function testRecordKeyMustBeDeclared(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->createDefinition(new ListPreferences(['name']), recordKey: 'missing');
    }

    /** @param list<int> $sizes */
    #[TestWith([[]])]
    #[TestWith([[10, 0]])]
    #[TestWith([[25, 50]])]
    public function testInvalidPageSizesOrMissingDefault(array $sizes): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->createDefinition(new ListPreferences(['name']), sizes: $sizes);
    }

    public function testCannotSortByAnInternalField(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->createDefinition(new ListPreferences(['name'], ['id' => SortDirection::Descending]));
    }

    public function testFieldChoiceMustBeEnabled(): void
    {
        $definition = $this->createDefinition(new ListPreferences(['name']));
        $this->expectException(InvalidArgumentException::class);
        $definition->validatePreferences(new ListPreferences(['other']));
    }

    /**
     * @param array<string,list<string>> $layouts
     * @param list<int> $sizes
     */
    private function createDefinition(
        ListPreferences $defaults,
        array $layouts = ['main' => []],
        string $recordKey = 'id',
        array $sizes = [10],
    ): ListDefinition {
        return new ListDefinition(
            $recordKey,
            [
                'id' => new Field(FieldType::Number, []),
                'name' => new Field(FieldType::Text, [FieldUse::Select, FieldUse::Sort]),
                'other' => new Field(FieldType::Text, [FieldUse::Select]),
            ],
            $layouts,
            $defaults,
            pageSizes: $sizes,
        );
    }
}
