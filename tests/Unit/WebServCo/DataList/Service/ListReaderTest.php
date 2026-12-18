<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\DataList\Service;

use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use WebServCo\DataList\Model\DataTransfer\Field;
use WebServCo\DataList\Model\DataTransfer\Filter\TextFilter;
use WebServCo\DataList\Model\DataTransfer\ListCriteria;
use WebServCo\DataList\Model\DataTransfer\ListDefinition;
use WebServCo\DataList\Model\DataTransfer\ListPage;
use WebServCo\DataList\Model\DataTransfer\ListPreferences;
use WebServCo\DataList\Model\DataTransfer\ListState;
use WebServCo\DataList\Model\DataTransfer\Pager;
use WebServCo\DataList\Model\Enum\FieldUse;
use WebServCo\DataList\Model\Enum\ListCapability;
use WebServCo\DataList\Model\Enum\SortDirection;
use WebServCo\DataList\Service\ListReader;

use function iterator_to_array;

#[CoversClass(ListPage::class)]
#[CoversClass(ListReader::class)]
#[UsesClass(Field::class)]
#[UsesClass(ListCriteria::class)]
#[UsesClass(ListDefinition::class)]
#[UsesClass(ListPreferences::class)]
#[UsesClass(ListState::class)]
#[UsesClass(Pager::class)]
#[UsesClass(TextFilter::class)]
final class ListReaderTest extends TestCase
{
    public function testPageAndCountShareCriteriaAndClampBeforeReading(): void
    {
        $factory = new SampleListFactory();
        $reader = new ListReader();
        $state = $factory->createState();
        $query = new SampleQuery($factory->getRecords());
        $page = $reader->readPage($query, $state);
        self::assertSame(11, $page->pager->total);
        self::assertSame(2, $page->pager->page);
        self::assertSame(10, $page->pager->offset);
        self::assertEquals([new SampleRecord(11, 'Same')], $page->records);
        $criteria = $query->pageCriteria;
        self::assertNotNull($criteria);
        self::assertSame($query->countCriteria, $criteria);
        self::assertSame($state->filters, $criteria->filters);
        self::assertSame(
            ['name' => SortDirection::Descending, 'id' => SortDirection::Ascending],
            $criteria->sort,
        );
    }

    public function testEmptyPageSkipsTheRecordQuery(): void
    {
        $factory = new SampleListFactory();
        $reader = new ListReader();
        $query = new SampleQuery([]);
        $page = $reader->readPage($query, $factory->createState());
        self::assertSame([], $page->records);
        self::assertSame(0, $page->pager->total);
        self::assertNull($query->pageCriteria);
    }

    public function testExportIteratesAllMatchesWithTheDisplayedCriteria(): void
    {
        $factory = new SampleListFactory();
        $reader = new ListReader();
        $state = $factory->createState();
        $records = $factory->getRecords();
        $query = new SampleQuery($records);
        $reader->readPage($query, $state);

        $export = new SampleQuery($records);
        $iterator = $reader->readExport($export, $state);
        self::assertNull($export->exportCriteria);
        self::assertSame($records, iterator_to_array($iterator));
        self::assertNull($export->countCriteria);
        self::assertNull($export->pageCriteria);
        self::assertEquals($query->pageCriteria, $export->exportCriteria);
    }

    /**
     * @param list<\WebServCo\DataList\Model\Enum\ListCapability> $capabilities
     * @param list<\WebServCo\DataList\Model\Enum\FieldUse> $uses
     */
    #[TestWith([[], [FieldUse::Select, FieldUse::Export]])]
    #[TestWith([[ListCapability::Export], [FieldUse::Select]])]
    public function testExportRequiresBothListAndFieldPermission(array $capabilities, array $uses): void
    {
        $reader = new ListReader();
        $query = new SampleQuery([]);
        $factory = new SampleListFactory();
        $state = $factory->createExportState($capabilities, $uses);

        $this->expectException(LogicException::class);
        $reader->readExport($query, $state);
    }
}
