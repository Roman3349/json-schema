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
            'prefixItems as an object' => ['{"prefixItems": {"a": {}}, "items": {}}', '/prefixItems'],
        ];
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
