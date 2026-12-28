<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\DataList\Service;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use WebServCo\DataList\Model\DataTransfer\Field;
use WebServCo\DataList\Model\DataTransfer\Filter\TextFilter;
use WebServCo\DataList\Model\DataTransfer\ListDefinition;
use WebServCo\DataList\Model\DataTransfer\ListPreferences;
use WebServCo\DataList\Model\DataTransfer\ListState;
use WebServCo\DataList\Model\Enum\SortDirection;
use WebServCo\DataList\Service\ListSort;

#[CoversClass(ListSort::class)]
#[UsesClass(Field::class)]
#[UsesClass(ListDefinition::class)]
#[UsesClass(ListPreferences::class)]
#[UsesClass(ListState::class)]
#[UsesClass(TextFilter::class)]
final class ListSortTest extends TestCase
{
    public function testPrimaryReplacesOtherPrioritiesAndTogglesOnlyTheCurrentPrimary(): void
    {
        $state = $this->createState();
        $sort = new ListSort($state);
        $byName = $sort->add('name', SortDirection::Ascending);
        $multi = new ListSort($byName);

        self::assertSame(['name' => SortDirection::Descending], $multi->primary('name')->preferences->sort);
        self::assertSame(['id' => SortDirection::Ascending], $multi->primary('id')->preferences->sort);
        self::assertSame(['id' => SortDirection::Ascending], $sort->primary('id')->preferences->sort);
    }

    public function testAdditionalPrioritiesKeepTheUniqueKeyLastAndPreserveOtherChoices(): void
    {
        $state = $this->createState();
        $sort = new ListSort($state);
        $next = $sort->add('name', SortDirection::Ascending);

        self::assertSame(
            ['name' => SortDirection::Ascending, 'id' => SortDirection::Descending],
            $next->preferences->sort,
        );
        self::assertSame(1, $next->page);
        self::assertSame(3, $state->page);
        self::assertSame(['id' => SortDirection::Descending], $state->preferences->sort);
        self::assertSame($state->filters, $next->filters);
        self::assertSame($state->preferences->fields, $next->preferences->fields);
        self::assertSame(25, $next->preferences->pageSize);
        self::assertSame('main', $next->preferences->layout);
    }

    public function testApplyingTheSameOrderAfterMovingTheKeyToTheEndKeepsThePage(): void
    {
        $sort = new ListSort($this->createState());
        $ordered = $sort->add('name', SortDirection::Ascending)->withPage(4);
        $editor = new ListSort($ordered);
        $next = $editor->apply(['id' => SortDirection::Descending, 'name' => SortDirection::Ascending]);

        self::assertSame($ordered->preferences->sort, $next->preferences->sort);
        self::assertSame(4, $next->page);
        self::assertSame([], $editor->apply([])->preferences->sort);
    }

    public function testReverseAndRemoveAffectOnlyOnePriority(): void
    {
        $sort = new ListSort($this->createState());
        $multi = new ListSort($sort->add('name', SortDirection::Ascending));
        $reversed = $multi->reverse('name');
        self::assertSame(
            ['name' => SortDirection::Descending, 'id' => SortDirection::Descending],
            $reversed->preferences->sort,
        );
        $editor = new ListSort($reversed);
        self::assertSame(['id' => SortDirection::Descending], $editor->remove('name')->preferences->sort);
        self::assertSame(
            ['name' => SortDirection::Descending, 'id' => SortDirection::Ascending],
            $editor->reverse('id')->preferences->sort,
        );
        self::assertSame([], $sort->remove('id')->preferences->sort);
    }

    public function testDuplicatePriorityIsRejected(): void
    {
        $sort = new ListSort($this->createState());
        $this->expectException(InvalidArgumentException::class);
        $sort->add('id', SortDirection::Ascending);
    }

    public function testUnknownPrimaryIsRejectedBeforeConvertingANumericStringToAnArrayKey(): void
    {
        $sort = new ListSort($this->createState());
        $this->expectException(InvalidArgumentException::class);
        $sort->primary('1');
    }

    public function testAnUnsortableFieldCannotBeAdded(): void
    {
        $sort = new ListSort($this->createState());
        $this->expectException(InvalidArgumentException::class);
        $sort->add('notes', SortDirection::Ascending);
    }

    public function testAnInactiveFieldCannotBeReversed(): void
    {
        $sort = new ListSort($this->createState());
        $this->expectException(InvalidArgumentException::class);
        $sort->reverse('name');
    }

    public function testAnInactiveFieldCannotBeRemoved(): void
    {
        $sort = new ListSort($this->createState());
        $this->expectException(InvalidArgumentException::class);
        $sort->remove('name');
    }

    private function createState(): ListState
    {
        $factory = new SampleListFactory();

        return new ListState(
            $factory->createConfigurableDefinition(),
            new ListPreferences(['name'], ['id' => SortDirection::Descending], 25, 'main'),
            3,
            ['name' => new TextFilter('Same')],
        );
    }
}
