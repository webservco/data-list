<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\DataList\Model\DataTransfer;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use WebServCo\DataList\Model\DataTransfer\Field;
use WebServCo\DataList\Model\DataTransfer\Filter\NumberRange;
use WebServCo\DataList\Model\DataTransfer\Filter\TextFilter;
use WebServCo\DataList\Model\DataTransfer\ListCriteria;
use WebServCo\DataList\Model\DataTransfer\ListDefinition;
use WebServCo\DataList\Model\DataTransfer\ListPreferences;
use WebServCo\DataList\Model\DataTransfer\ListState;
use WebServCo\DataList\Model\Enum\FieldType;
use WebServCo\DataList\Model\Enum\FieldUse;
use WebServCo\DataList\Model\Enum\ListCapability;
use WebServCo\DataList\Model\Enum\SortDirection;

#[CoversClass(ListCriteria::class)]
#[CoversClass(ListState::class)]
#[UsesClass(Field::class)]
#[UsesClass(ListDefinition::class)]
#[UsesClass(ListPreferences::class)]
#[UsesClass(NumberRange::class)]
#[UsesClass(TextFilter::class)]
final class ListStateTest extends TestCase
{
    public function testDefaultsAllowResponsiveLayoutsAndIncludeTheirRequirements(): void
    {
        $state = $this->createState();
        self::assertSame([10, 25, 50, 100], $state->definition->pageSizes);
        self::assertSame(1, $state->page);
        self::assertSame(10, $state->preferences->pageSize);
        self::assertSame(['name'], $state->preferences->fields);
        self::assertNull($state->preferences->layout);

        $criteria = new ListCriteria($state);
        self::assertSame(['name', 'image', 'id'], $criteria->requiredFields);
        self::assertSame(['name'], $criteria->exportFields);
        self::assertSame(['name' => SortDirection::Ascending, 'id' => SortDirection::Ascending], $criteria->sort);
    }

    public function testExportIsDisabledUnlessEnabledForTheList(): void
    {
        $definition = new ListDefinition(
            'name',
            ['name' => new Field(FieldType::Text, [FieldUse::Select, FieldUse::Export])],
            ['main' => []],
            new ListPreferences(['name']),
        );
        $state = new ListState($definition);
        $criteria = new ListCriteria($state);
        self::assertSame([], $criteria->exportFields);
    }

    public function testLayoutAndFieldChangesKeepPageAndHiddenFilters(): void
    {
        $state = $this->createState();
        $filters = ['field:42' => new NumberRange(0)];
        $state = $state->withFilters($filters);
        $sort = ['rank' => SortDirection::Descending, 'name' => SortDirection::Ascending];
        $state = $state->withPreferences(new ListPreferences(['name', 'rank'], $sort, 25, 'tiles'));
        $state = $state->withPage(3);
        $changed = $state->withPreferences(new ListPreferences(['name', 'rank'], $sort, 25, 'main'));
        $criteria = new ListCriteria($changed);

        self::assertSame('tiles', $state->preferences->layout);
        self::assertSame('main', $changed->preferences->layout);
        self::assertSame(3, $changed->page);
        self::assertSame(25, $changed->preferences->pageSize);
        self::assertSame($filters, $criteria->filters);
        self::assertSame(['name', 'rank', 'field:42', 'id'], $criteria->requiredFields);
        self::assertSame(['name'], $criteria->exportFields);
        self::assertSame($sort + ['id' => SortDirection::Ascending], $criteria->sort);

        $changed = $changed->withPreferences(new ListPreferences(['name'], $sort, 25, 'main'));
        self::assertSame(3, $changed->page);
        $criteria = new ListCriteria($changed);
        self::assertSame(['name', 'field:42', 'rank', 'id'], $criteria->requiredFields);
    }

    public function testFilteringResetsPageAndClearingKeepsPreferences(): void
    {
        $state = $this->createState();
        $state = $state->withPage(3);
        $filtered = $state->withFilters(['name' => new TextFilter(" \t"), 'field:42' => new NumberRange(0)]);
        self::assertSame(1, $filtered->page);
        self::assertArrayNotHasKey('name', $filtered->filters);
        self::assertArrayHasKey('field:42', $filtered->filters);
        self::assertSame([], $state->filters);

        $filtered = $filtered->withPage(2);
        $cleared = $filtered->withFilters([]);
        self::assertSame(1, $cleared->page);
        self::assertSame([], $cleared->filters);
        self::assertSame($state->preferences, $cleared->preferences);
    }

    public function testPageSizeAndSortResetThePageAndKeepFilters(): void
    {
        $state = $this->createState();
        $state = $state->withFilters(['name' => new TextFilter('0')]);
        $state = $state->withPage(4);
        $preferences = new ListPreferences(['name'], $state->preferences->sort, 100);
        $resized = $state->withPreferences($preferences);
        self::assertSame(1, $resized->page);
        self::assertSame($state->filters, $resized->filters);

        $sorted = $state->withPreferences(new ListPreferences(['name'], ['id' => SortDirection::Descending]));
        self::assertSame(1, $sorted->page);
        $criteria = new ListCriteria($sorted);
        self::assertSame(['id' => SortDirection::Descending], $criteria->sort);

        $unsorted = $state->withPreferences(new ListPreferences(['name']));
        $criteria = new ListCriteria($unsorted);
        self::assertSame(['id' => SortDirection::Ascending], $criteria->sort);
    }

    #[TestWith(['missing'])]
    #[TestWith(['image'])]
    #[TestWith(['field:42'])]
    public function testUnknownDisabledOrMismatchedFilterIsRejected(string $key): void
    {
        $state = $this->createState();
        $this->expectException(InvalidArgumentException::class);
        $state->withFilters([$key => new TextFilter('0')]);
    }

    public function testRejectPageZero(): void
    {
        $state = $this->createState();
        $this->expectException(InvalidArgumentException::class);
        $state->withPage(0);
    }

    #[TestWith(['name', 200, null])]
    #[TestWith(['name', -1, null])]
    #[TestWith(['name', 10, 'missing'])]
    #[TestWith(['image', 10, null])]
    #[TestWith(['removed', 10, null])]
    public function testRejectInvalidOrStalePreferences(string $key, int $size, ?string $layout): void
    {
        $state = $this->createState();
        $this->expectException(InvalidArgumentException::class);
        $state->withPreferences(new ListPreferences([$key], pageSize: $size, layout: $layout));
    }

    private function createState(): ListState
    {
        $definition = new ListDefinition(
            'id',
            [
                'field:42' => new Field(FieldType::Number, [FieldUse::Filter]),
                'id' => new Field(FieldType::Number, [FieldUse::Sort]),
                'image' => new Field(FieldType::Text, []),
                'name' => new Field(
                    FieldType::Text,
                    [FieldUse::Select, FieldUse::Sort, FieldUse::Filter, FieldUse::Export],
                ),
                'rank' => new Field(FieldType::Number, [FieldUse::Select, FieldUse::Sort]),
            ],
            ['main' => [], 'tiles' => ['image', 'name']],
            new ListPreferences(['name'], ['name' => SortDirection::Ascending]),
            [ListCapability::ChooseFields, ListCapability::Export],
        );

        return new ListState($definition);
    }
}
