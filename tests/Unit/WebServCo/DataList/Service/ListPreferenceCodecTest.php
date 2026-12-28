<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\DataList\Service;

use InvalidArgumentException;
use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use WebServCo\DataList\Model\DataTransfer\Field;
use WebServCo\DataList\Model\DataTransfer\ListDefinition;
use WebServCo\DataList\Model\DataTransfer\ListPreferences;
use WebServCo\DataList\Model\Enum\SortDirection;
use WebServCo\DataList\Service\ListPreferenceCodec;

#[CoversClass(ListPreferenceCodec::class)]
#[UsesClass(Field::class)]
#[UsesClass(ListDefinition::class)]
#[UsesClass(ListPreferences::class)]
final class ListPreferenceCodecTest extends TestCase
{
    public function testRoundTripPreservesFieldOrderSortPrioritiesSizeAndLayout(): void
    {
        $factory = new SampleListFactory();
        $codec = new ListPreferenceCodec();
        $preferences = new ListPreferences(
            ['notes', 'name'],
            ['name' => SortDirection::Descending, 'id' => SortDirection::Ascending],
            50,
            'main',
        );
        $json = '{"fields":["notes","name"],"layout":"main","size":50,"sort":{"name":"desc","id":"asc"}}';
        self::assertSame($json, $codec->encode($preferences));

        $decoded = $codec->decode($json, $factory->createConfigurableDefinition());
        self::assertEquals($preferences, $decoded);
        self::assertSame($preferences->sort, $decoded->sort);
    }

    public function testASelectableRecordKeyCanBeOmittedEvenWhenItIsVisibleByDefault(): void
    {
        $factory = new SampleListFactory();
        $definition = $factory->createConfigurableDefinition();
        $codec = new ListPreferenceCodec();
        $preferences = $codec->decode('{"fields":["name"],"sort":[],"size":10}', $definition);

        self::assertSame(['name'], $preferences->fields);
        self::assertNull($preferences->layout);
        self::assertSame([], $preferences->sort);
        self::assertSame('{"fields":["name"],"layout":null,"size":10,"sort":[]}', $codec->encode($preferences));
    }

    public function testMalformedJsonIsRejected(): void
    {
        $factory = new SampleListFactory();
        $codec = new ListPreferenceCodec();
        $this->expectException(JsonException::class);
        $codec->decode('{', $factory->createConfigurableDefinition());
    }

    #[DataProvider('invalidPreferences')]
    public function testInvalidPreferencesAreRejectedAgainstTheCurrentDefinition(string $json): void
    {
        $factory = new SampleListFactory();
        $codec = new ListPreferenceCodec();
        $this->expectException(InvalidArgumentException::class);
        $codec->decode($json, $factory->createConfigurableDefinition());
    }

    /** @return iterable<string,array{string}> */
    public static function invalidPreferences(): iterable
    {
        yield 'missing preferences' => ['{}'];
        yield 'missing fields' => ['{"size":10,"sort":[]}'];
        yield 'non-string field' => ['{"fields":[1],"sort":[],"size":25}'];
        yield 'removed field' => ['{"fields":["removed"],"sort":[],"size":25}'];
        yield 'repeated field' => ['{"fields":["id","id"],"sort":[],"size":25}'];
        yield 'missing sort' => ['{"fields":["id"],"size":25}'];
        yield 'lost sort permission' => ['{"fields":["id"],"sort":{"notes":"desc"},"size":25}'];
        yield 'invalid direction' => ['{"fields":["id"],"sort":{"name":"down"},"size":25}'];
        yield 'numeric sort key' => ['{"fields":["id"],"sort":{"1":"asc"},"size":25}'];
        yield 'sort array' => ['{"fields":["id"],"sort":["asc"],"size":25}'];
        yield 'size removed' => ['{"fields":["id"],"sort":[],"size":200}'];
        yield 'size as text' => ['{"fields":["id"],"sort":[],"size":"25"}'];
        yield 'layout removed' => ['{"fields":["id"],"sort":[],"size":25,"layout":"gone"}'];
        yield 'layout as number' => ['{"fields":["id"],"sort":[],"size":25,"layout":1}'];
    }
}
