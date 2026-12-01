<?php

declare(strict_types=1);

namespace Guuzen\JsonSchemaCodegen\Schema;

use Guuzen\JsonSchemaCodegen\Schema\Keyword\DefaultValue;
use Guuzen\JsonSchemaCodegen\Schema\Keyword\Ref;
use Guuzen\JsonSchemaCodegen\Schema\Keyword\SchemaType;

/**
 * Represents a JSON Schema object.
 * The structure mirrors the JSON Schema draft — a schema can recursively contain other schemas.
 *
 * @see https://json-schema.org/draft/2020-12
 */
final readonly class Schema
{
    /**
     * @param SchemaType|list<SchemaType>|null $type
     * @param array<string, Schema>|null       $properties
     * @param list<Schema>|null                $anyOf
     * @param list<string|int>|null            $enum
     * @param array<string, mixed>             $extensions custom "x-*" keywords with their raw values
     */
    public function __construct(
        public SchemaType|array|null $type = null,
        public ?bool $required = null,
        public ?array $properties = null,
        public ?Schema $items = null,
        public ?Ref $ref = null,
        public ?array $anyOf = null,
        public ?array $enum = null,
        public ?string $title = null,
        public ?string $description = null,
        public ?int $minimum = null,
        public ?int $maximum = null,
        public ?int $minLength = null,
        public ?int $maxLength = null,
        public ?int $minItems = null,
        public ?int $maxItems = null,
        public ?DefaultValue $default = null,
        public ?string $format = null,
        public ?string $pattern = null,
        public array $extensions = [],
    )
    {
    }
}
