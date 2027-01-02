<?php

declare(strict_types=1);

namespace JsonSchema\Tests\Constraints;

use JsonSchema\Constraints\Constraint;
use JsonSchema\Validator;
use PHPUnit\Framework\TestCase;

class BooleanItemsTest extends TestCase
{
    /**
     * @dataProvider provideSchemas
     *
     * @param list<array{string, string}> $expectedErrors
     */
    public function testBooleanItems(string $schema, string $data, array $expectedErrors): void
    {
        foreach ([Constraint::CHECK_MODE_NORMAL, Constraint::CHECK_MODE_TYPE_CAST, Constraint::CHECK_MODE_APPLY_DEFAULTS] as $checkMode) {
            $decodedData = json_decode($data, $checkMode === Constraint::CHECK_MODE_TYPE_CAST);

            $validator = new Validator();
            $validator->validate($decodedData, json_decode($schema), $checkMode);

            self::assertSame($expectedErrors, array_map(static function (array $error): array {
                return [$error['pointer'], $error['constraint']['name']];
            }, $validator->getErrors()));
        }
    }

    /**
     * @return \Generator<string, array{string, string, list<array{string, string}>}>
     */
    public static function provideSchemas(): \Generator
    {
        yield 'false rejects each item' => ['{"items": false}', '[1, 2]', [['/0', 'false'], ['/1', 'false']]];
        yield 'false allows an empty array' => ['{"items": false}', '[]', []];
        yield 'false ignores other types' => ['{"items": false}', '{"a": 1}', []];
        yield 'false ignores additionalItems' => ['{"items": false, "additionalItems": true}', '[1]', [['/0', 'false']]];
        yield 'false in a property' => ['{"properties": {"a": {"items": false}}}', '{"a": [1]}', [['/a/0', 'false']]];
        yield 'true allows any item' => ['{"items": true}', '[1, "x"]', []];
    }
}
