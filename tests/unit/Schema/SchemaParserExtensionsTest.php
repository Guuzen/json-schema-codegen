<?php

declare(strict_types=1);

namespace Guuzen\JsonSchemaCodegen\Tests\Unit\Schema;

use Guuzen\JsonSchemaCodegen\Schema\Schema;
use Guuzen\JsonSchemaCodegen\Schema\SchemaParser;
use Guuzen\JsonSchemaCodegen\Uri\AbsoluteUri;
use PHPUnit\Framework\TestCase;

/**
 * Extension keywords are custom keywords prefixed with "x-" (OpenAPI convention, reserved for
 * extensions in the JSON Schema release after 2020-12). They carry intent that is generic across
 * languages — e.g. "x-sensitive: true" to strip a field from logs in both PHP and Java — so the
 * parser keeps them on Schema::$extensions for custom generators to read, instead of dropping them.
 */
final class SchemaParserExtensionsTest extends TestCase
{
    /**
     * Every "x-*" keyword on a schema node is kept with its original key (prefix included)
     * and its raw value untouched, so generators see exactly what the schema author wrote.
     */
    public function testKeepsExtensionKeywordsWithTheirRawValues(): void
    {
        $schema = $this->parse([
            'type' => 'string',
            'x-sensitive' => true,
            'x-meta' => ['owner' => 'billing'],
        ]);

        self::assertSame(
            ['x-sensitive' => true, 'x-meta' => ['owner' => 'billing']],
            $schema->extensions,
        );
    }

    /**
     * Only keywords prefixed with "x-" are extensions; any other keyword is left out, even one
     * the parser does not support yet (e.g. "readOnly").
     *
     * Why: if unsupported keywords were collected, a generator could start reading
     * extensions['readOnly']. Once the parser learns "readOnly", it would no longer land in
     * extensions and that generator would silently break. "x-" keywords never become standard,
     * so they stay in extensions for good.
     */
    public function testIgnoresKeywordsWithoutExtensionPrefix(): void
    {
        $schema = $this->parse([
            'type' => 'string',
            'description' => 'Card number',
            'readOnly' => true,
            'sensitive' => true,
            'x-sensitive' => true,
        ]);

        self::assertSame(['x-sensitive' => true], $schema->extensions);
    }

    /**
     * Keywords are case-sensitive in JSON Schema ("Type" is not "type"), so only a lowercase
     * "x-" prefix marks an extension; "X-Sensitive" is an unknown keyword and is left out.
     */
    public function testIgnoresKeywordsWithUppercasePrefix(): void
    {
        $schema = $this->parse([
            'type' => 'string',
            'X-Sensitive' => true,
            'x-sensitive' => true,
        ]);

        self::assertSame(['x-sensitive' => true], $schema->extensions);
    }

    /**
     * Extensions are most useful on properties (e.g. marking a single field as sensitive
     * so it is stripped from logs), so property schemas must keep their own extensions.
     */
    public function testKeepsExtensionKeywordsOnProperties(): void
    {
        $schema = $this->parse([
            'type' => 'object',
            'properties' => [
                'card' => ['type' => 'string', 'x-sensitive' => true],
            ],
        ]);

        self::assertSame(['x-sensitive' => true], $schema->properties['card']->extensions ?? null);
    }

    /**
     * A property usually points to a shared type via $ref, while the extension describes the
     * property itself (the card field is sensitive, not every use of CardNumber). Since 2020-12,
     * keywords next to $ref are no longer ignored, so the extension is kept alongside the ref.
     */
    public function testKeepsExtensionKeywordsNextToRef(): void
    {
        $schema = $this->parse([
            'type' => 'object',
            'properties' => [
                'card' => ['$ref' => 'CardNumber.json', 'x-sensitive' => true],
            ],
        ]);

        self::assertSame(['x-sensitive' => true], $schema->properties['card']->extensions ?? null);
    }

    /**
     * Array item schemas are parsed as separate nodes, so they must keep their own extensions
     * (e.g. marking every element of a list as sensitive).
     */
    public function testKeepsExtensionKeywordsOnItems(): void
    {
        $schema = $this->parse([
            'type' => 'array',
            'items' => ['type' => 'string', 'x-sensitive' => true],
        ]);

        self::assertSame(['x-sensitive' => true], $schema->items?->extensions);
    }

    /**
     * Each anyOf branch is a separate schema node, so each branch must keep its own extensions
     * independently of the other branches.
     */
    public function testKeepsExtensionKeywordsOnAnyOfBranches(): void
    {
        $schema = $this->parse([
            'anyOf' => [
                ['type' => 'string', 'x-branch' => 'a'],
                ['type' => 'integer', 'x-branch' => 'b'],
            ],
        ]);

        self::assertSame(
            [['x-branch' => 'a'], ['x-branch' => 'b']],
            array_map(static fn(Schema $branch): array => $branch->extensions, $schema->anyOf ?? []),
        );
    }

    /**
     * A schema without extension keywords has an empty extensions map, so generators can
     * look up a keyword without null checks.
     */
    public function testHasNoExtensionsWhenSchemaDeclaresNone(): void
    {
        $schema = $this->parse(['type' => 'string']);

        self::assertSame([], $schema->extensions);
    }

    /**
     * @param array<string, mixed> $node
     */
    private function parse(array $node): Schema
    {
        return new SchemaParser()->parse($node, new AbsoluteUri('file:///schemas/Card.json'));
    }
}
