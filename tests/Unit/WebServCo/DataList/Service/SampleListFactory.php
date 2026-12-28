<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\DataList\Service;

use WebServCo\DataList\Model\DataTransfer\Field;
use WebServCo\DataList\Model\DataTransfer\Filter\TextFilter;
use WebServCo\DataList\Model\DataTransfer\ListDefinition;
use WebServCo\DataList\Model\DataTransfer\ListPreferences;
use WebServCo\DataList\Model\DataTransfer\ListState;
use WebServCo\DataList\Model\Enum\FieldType;
use WebServCo\DataList\Model\Enum\FieldUse;
use WebServCo\DataList\Model\Enum\ListCapability;
use WebServCo\DataList\Model\Enum\SortDirection;

final class SampleListFactory
{
    /** @return list<\Tests\Unit\WebServCo\DataList\Service\SampleRecord> */
    public function getRecords(): array
    {
        $records = [];
        for ($id = 1; $id <= 11; $id += 1) {
            $records[] = new SampleRecord($id, 'Same');
        }

        return $records;
    }

    /**
     * @param list<\WebServCo\DataList\Model\Enum\ListCapability> $capabilities
     * @param list<\WebServCo\DataList\Model\Enum\FieldUse> $uses
     */
    public function createExportState(array $capabilities, array $uses): ListState
    {
        $definition = new ListDefinition(
            'name',
            ['name' => new Field(FieldType::Text, $uses)],
            ['main' => []],
            new ListPreferences(['name']),
            $capabilities,
        );

        return new ListState($definition);
    }

    public function createConfigurableDefinition(): ListDefinition
    {
        $uses = [FieldUse::Select, FieldUse::Sort, FieldUse::Filter];

        return new ListDefinition(
            'id',
            [
                'id' => new Field(FieldType::Number, $uses),
                'name' => new Field(FieldType::Text, $uses),
                'notes' => new Field(FieldType::Text, [FieldUse::Select]),
            ],
            ['main' => []],
            new ListPreferences(['id', 'name']),
            [ListCapability::ChooseFields],
        );
    }

    public function createState(): ListState
    {
        $uses = [FieldUse::Select, FieldUse::Sort, FieldUse::Filter, FieldUse::Export];
        $definition = new ListDefinition(
            'id',
            ['id' => new Field(FieldType::Number, []), 'name' => new Field(FieldType::Text, $uses)],
            ['main' => []],
            new ListPreferences(['name'], ['name' => SortDirection::Descending]),
            [ListCapability::Export],
        );

        return new ListState($definition, page: 10, filters: ['name' => new TextFilter('Same')]);
    }
}
