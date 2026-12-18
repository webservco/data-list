<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\DataList\Model\DataTransfer;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use WebServCo\DataList\Model\DataTransfer\Field;
use WebServCo\DataList\Model\DataTransfer\Filter\ChoiceFilter;
use WebServCo\DataList\Model\DataTransfer\Filter\DateRange;
use WebServCo\DataList\Model\DataTransfer\Filter\NumberRange;
use WebServCo\DataList\Model\DataTransfer\Filter\TextFilter;
use WebServCo\DataList\Model\Enum\FieldType;
use WebServCo\DataList\Model\Enum\FieldUse;
use WebServCo\DataList\Model\Enum\TextMatch;

use const INF;
use const NAN;

#[CoversClass(ChoiceFilter::class)]
#[CoversClass(DateRange::class)]
#[CoversClass(Field::class)]
#[CoversClass(NumberRange::class)]
#[CoversClass(TextFilter::class)]
final class FilterTest extends TestCase
{
    public function testFieldMustAllowFilteringEvenIfTheTypeMatches(): void
    {
        $field = new Field(FieldType::Text, [FieldUse::Select]);
        self::assertTrue($field->allows(FieldUse::Select));
        self::assertFalse($field->allows(FieldUse::Filter));
        $this->expectException(InvalidArgumentException::class);
        $field->validateFilter(new TextFilter('value'));
    }

    public function testZeroIsLiteralAndContainsIsTheDefault(): void
    {
        $filter = new TextFilter(' 0 ');
        self::assertSame('0', $filter->text);
        self::assertSame(TextMatch::Contains, $filter->mode);
    }

    #[TestWith([TextMatch::Contains])]
    #[TestWith([TextMatch::StartsWith])]
    #[TestWith([TextMatch::Exact])]
    public function testPlainTextKeepsItsModeAndLiteralCharacters(TextMatch $mode): void
    {
        $filter = new TextFilter('  -"abc%_ "  ', $mode);
        self::assertSame('-"abc%_ "', $filter->text);
        self::assertSame($mode, $filter->mode);
        self::assertTrue($filter->matchesField(new Field(FieldType::Text, [FieldUse::Filter])));
        self::assertFalse($filter->matchesField(new Field(FieldType::Date, [FieldUse::Filter])));
    }

    public function testChoicesDistinguishFalseFromAString(): void
    {
        $boolean = new Field(FieldType::Boolean, [FieldUse::Filter]);
        $enum = new Field(FieldType::Enumeration, [FieldUse::Filter], ['0', '1']);
        $negative = new ChoiceFilter(false);
        $zero = new ChoiceFilter('0');
        $unknown = new ChoiceFilter('other');

        self::assertTrue($negative->matchesField($boolean));
        self::assertFalse($zero->matchesField($boolean));
        self::assertFalse($negative->matchesField($enum));
        self::assertTrue($zero->matchesField($enum));
        self::assertFalse($unknown->matchesField($enum));
        self::assertFalse($zero->matchesField(new Field(FieldType::Text, [FieldUse::Filter])));
    }

    /** @param list<string> $choices */
    #[TestWith([FieldType::Enumeration, []])]
    #[TestWith([FieldType::Enumeration, ['a', 'a']])]
    #[TestWith([FieldType::Enumeration, ['']])]
    #[TestWith([FieldType::Boolean, ['yes']])]
    public function testInvalidChoicesAreRejected(FieldType $type, array $choices): void
    {
        $this->expectException(InvalidArgumentException::class);
        $field = new Field($type, [FieldUse::Filter], $choices);
        self::fail('Accepted invalid choices for ' . $field->type->name);
    }

    public function testInclusiveAndOpenRanges(): void
    {
        $number = new Field(FieldType::Number, [FieldUse::Filter]);
        $date = new Field(FieldType::Date, [FieldUse::Filter]);
        $negative = new NumberRange(maximum: -0.5);
        $zero = new NumberRange(0, 0);
        $leapDay = new DateRange('2024-02-29', '2024-02-29');
        $since = new DateRange('2024-02-29');

        self::assertTrue($zero->matchesField($number));
        self::assertFalse($zero->matchesField($date));
        self::assertNull($negative->minimum);
        self::assertSame(-0.5, $negative->maximum);
        self::assertTrue($leapDay->matchesField($date));
        self::assertFalse($leapDay->matchesField($number));
        self::assertSame('2024-02-29', $since->from);
        self::assertNull($since->to);
    }

    #[TestWith([null, null])]
    #[TestWith([2, 1])]
    #[TestWith([NAN, null])]
    #[TestWith([0, INF])]
    public function testRejectInvalidNumbers(float|int|null $minimum, float|int|null $maximum): void
    {
        $this->expectException(InvalidArgumentException::class);
        $range = new NumberRange($minimum, $maximum);
        self::fail('Accepted number range starting at ' . (string) $range->minimum);
    }

    #[TestWith([null, null])]
    #[TestWith(['2024-05-01', '2024-04-30'])]
    #[TestWith(['2023-02-29', null])]
    #[TestWith([null, '2024-2-29'])]
    #[TestWith([null, '0000-01-01'])]
    public function testRejectInvalidDates(?string $from, ?string $to): void
    {
        $this->expectException(InvalidArgumentException::class);
        $range = new DateRange($from, $to);
        self::fail('Accepted date range starting at ' . (string) $range->from);
    }
}
