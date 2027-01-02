<?php

declare(strict_types=1);

namespace JsonSchema\Tests\Constraints\Draft2020;

use JsonSchema\Constraints\Constraint;
use JsonSchema\DraftIdentifiers;
use JsonSchema\Exception\InvalidSchemaException;
use JsonSchema\Validator;
use PHPUnit\Framework\TestCase;

class ItemsConstraintTest extends TestCase
{
    public function testAnArrayOfSchemasThrows(): void
    {
        $this->expectException(InvalidSchemaException::class);
        $this->expectExceptionMessage('use prefixItems for an array of schemas');

        $this->validate('{"items": [{"type": "integer"}]}', '["a"]');
    }

    /**
     * @dataProvider provideInvalidSchemas
     */
    public function testInvalidSchemaIsReported(string $schema, string $pointer): void
    {
        $validator = $this->validate($schema, '["a"]', Constraint::CHECK_MODE_VALIDATE_SCHEMA);

        self::assertSame(0, $validator->numErrors(Validator::ERROR_DOCUMENT_VALIDATION));
        self::assertContains($pointer, array_column($validator->getErrors(Validator::ERROR_SCHEMA_VALIDATION), 'pointer'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideInvalidSchemas(): array
    {
        return [
            'items as an array of schemas' => ['{"items": [{"type": "integer"}]}', '/items'],
            'items in a subschema' => ['{"allOf": [{"items": [true]}]}', '/allOf/0/items'],
            'contains as a number' => ['{"contains": 5}', '/contains'],
            'allOf as a number' => ['{"allOf": 5}', '/allOf'],
            'prefixItems as an object' => ['{"prefixItems": {"a": {}}, "items": {}}', '/prefixItems'],
        ];
    }

    public function testInvalidSchemaOutsideOfTheKnownKeywordsThrows(): void
    {
        $this->expectException(InvalidSchemaException::class);

        $this->validate(
            '{"type": "object", "allOf": [{"$ref": "#/components/x"}], "components": {"x": {"items": [true]}}}',
            '["a"]',
            Constraint::CHECK_MODE_VALIDATE_SCHEMA
        );
    }

    public function testRefToTheAnchorOfTheMetaSchema(): void
    {
        $schema = '{"$ref": "https://json-schema.org/draft/2020-12/schema#meta"}';

        self::assertTrue($this->validate($schema, '{"type": "string"}')->isValid());
        self::assertFalse($this->validate($schema, '{"type": 5}')->isValid());
    }

    public function testRepeatedEnumValuesAreAllowed(): void
    {
        $validator = $this->validate('{"items": {"enum": ["a", "a", "b"]}}', '["b"]', Constraint::CHECK_MODE_VALIDATE_SCHEMA);

        self::assertSame([], $validator->getErrors());
    }

    private function validate(string $schema, string $data, int $checkMode = 0): Validator
    {
        $decodedSchema = json_decode($schema);
        $decodedSchema->{'$schema'} = DraftIdentifiers::DRAFT_2020_12;
        $decodedData = json_decode($data);

        $validator = new Validator();
        $validator->validate($decodedData, $decodedSchema, Constraint::CHECK_MODE_STRICT | $checkMode);

        return $validator;
    }
}
