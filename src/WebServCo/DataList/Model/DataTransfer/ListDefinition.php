<?php

declare(strict_types=1);

namespace WebServCo\DataList\Model\DataTransfer;

use InvalidArgumentException;
use WebServCo\Data\Contract\Transfer\DataTransferInterface;
use WebServCo\DataList\Model\Enum\FieldUse;
use WebServCo\DataList\Model\Enum\ListCapability;

use function array_keys;
use function in_array;
use function is_string;
use function trim;

final readonly class ListDefinition implements DataTransferInterface
{
    /**
     * @param array<string,\WebServCo\DataList\Model\DataTransfer\Field> $fields By stable field key.
     * @param array<string,list<string>> $layouts Extra fields required by each layout.
     * @param list<\WebServCo\DataList\Model\Enum\ListCapability> $capabilities
     * @param list<int> $pageSizes
     */
    public function __construct(
        public string $recordKey,
        public array $fields,
        public array $layouts,
        public ListPreferences $defaults,
        public array $capabilities = [],
        public array $pageSizes = [10, 25, 50, 100],
    ) {
        $this->getField($recordKey);
        $this->validateKeys(array_keys($fields));
        $this->validateKeys(array_keys($layouts));
        $this->validateLayouts();

        foreach ($pageSizes as $size) {
            if ($size < 1) {
                throw new InvalidArgumentException('Page sizes must be positive.');
            }
        }

        $this->validatePreferences($defaults);
    }

    public function getField(string $key): Field
    {
        return $this->fields[$key] ?? throw new InvalidArgumentException('Unknown field key.');
    }

    public function allows(ListCapability $capability): bool
    {
        return in_array($capability, $this->capabilities, true);
    }

    public function validatePreferences(ListPreferences $preferences): void
    {
        if (!in_array($preferences->pageSize, $this->pageSizes, true)) {
            throw new InvalidArgumentException('Unsupported page size.');
        }

        if ($preferences->layout !== null && !isset($this->layouts[$preferences->layout])) {
            throw new InvalidArgumentException('Unknown layout.');
        }

        if (!$this->allows(ListCapability::ChooseFields) && $preferences->fields !== $this->defaults->fields) {
            throw new InvalidArgumentException('The fields of this list are fixed.');
        }

        $this->validateFieldUse($preferences->fields, FieldUse::Select);
        $this->validateFieldUse(array_keys($preferences->sort), FieldUse::Sort);
    }

    private function validateLayouts(): void
    {
        foreach ($this->layouts as $requiredFields) {
            foreach ($requiredFields as $key) {
                $this->getField($key);
            }
        }
    }

    /** @param list<string> $keys */
    private function validateFieldUse(array $keys, FieldUse $use): void
    {
        foreach ($keys as $key) {
            if (!$this->getField($key)->allows($use)) {
                throw new InvalidArgumentException('Unsupported field use.');
            }
        }
    }

    /** @param list<int|string> $keys */
    private function validateKeys(array $keys): void
    {
        if ($keys === []) {
            throw new InvalidArgumentException('Define at least one field and layout.');
        }

        foreach ($keys as $key) {
            if (!is_string($key) || trim($key) === '') {
                throw new InvalidArgumentException('Field and layout keys must be non-blank strings.');
            }
        }
    }
}
