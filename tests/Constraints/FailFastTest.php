<?php

declare(strict_types=1);

namespace JsonSchema\Tests\Constraints;

use JsonSchema\Constraints\Constraint;
use JsonSchema\Constraints\Factory;
use JsonSchema\DraftIdentifiers;
use JsonSchema\Exception\UnresolvableJsonPointerException;
use JsonSchema\SchemaStorage;
use JsonSchema\Validator;
use PHPUnit\Framework\TestCase;

class FailFastTest extends TestCase
{
    /**
     * The branches of oneOf, anyOf, not and if are evaluated up to their first error, as only their validity is
     * needed. All errors must still be reported, as before.
     *
     * @dataProvider provideCases
     *
     * @param list<array{string, string}> $expectedErrors pointer and constraint name of each error
     */
    public function testAllErrorsAreReportedByDefault(string $dialect, string $schema, string $data, array $expectedErrors): void
    {
        $errors = $this->validate($dialect, $schema, $data, Constraint::CHECK_MODE_STRICT);

        self::assertSame($expectedErrors, $errors);
    }

    /**
     * @dataProvider provideCases
     *
     * @param list<array{string, string}> $expectedErrors
     */
    public function testFailFastReportsOnlyTheFirstError(string $dialect, string $schema, string $data, array $expectedErrors): void
    {
        $errors = $this->validate($dialect, $schema, $data, Constraint::CHECK_MODE_STRICT | Constraint::CHECK_MODE_FAIL_FAST);

        self::assertCount(1, $errors);
    }

    /**
     * @dataProvider provideDialects
     */
    public function testFailFastReportsNoErrorForAValidValue(string $dialect): void
    {
        $schema = '{"properties": {"p": {"oneOf": [{"type": "integer"}, {"items": {"anyOf": [{"type": "string"}, {"type": "boolean"}]}}]}}}';

        $errors = $this->validate($dialect, $schema, '{"p": ["x", true]}', Constraint::CHECK_MODE_STRICT | Constraint::CHECK_MODE_FAIL_FAST);

        self::assertSame([], $errors);
    }

    /**
     * With exceptions, a branch must not throw its first error before the other branches are evaluated.
     *
     * @dataProvider provideDialects
     */
    public function testAnyOfWithAMatchDoesNotThrowWithExceptions(string $dialect): void
    {
        $errors = $this->validate($dialect, '{"anyOf": [{"type": "string"}, {"type": "integer"}]}', '1', Constraint::CHECK_MODE_STRICT | Constraint::CHECK_MODE_EXCEPTIONS);

        self::assertSame([], $errors);
    }

    /**
     * @dataProvider provideDialects
     */
    public function testFailFastDoesNotAffectTheNextValidation(string $dialect): void
    {
        $schema = json_decode('{"properties": {"a": {"type": "integer"}, "b": {"type": "integer"}}}');
        $schema->{'$schema'} = $dialect;
        $data = json_decode('{"a": "x", "b": "y"}');

        $validator = new Validator();
        $validator->validate($data, $schema, Constraint::CHECK_MODE_STRICT | Constraint::CHECK_MODE_FAIL_FAST);
        self::assertCount(1, $validator->getErrors());

        $validator->validate($data, $schema, Constraint::CHECK_MODE_STRICT);
        self::assertCount(2, $validator->getErrors());
    }

    /**
     * @dataProvider provideDialects
     */
    public function testFailFastDoesNotAffectTheNextValidationAfterAnEarlyExit(string $dialect): void
    {
        $factory = new Factory(null, null, Constraint::CHECK_MODE_STRICT);
        $validator = new Validator($factory);
        $data = 1;
        $booleanSchema = true;
        $validator->validate($data, $booleanSchema, Constraint::CHECK_MODE_STRICT | Constraint::CHECK_MODE_FAIL_FAST);
        self::assertSame(Constraint::CHECK_MODE_STRICT, $factory->getConfig());

        $brokenSchema = (object) ['$schema' => $dialect, '$ref' => '#/missing'];
        try {
            $validator->validate($data, $brokenSchema, Constraint::CHECK_MODE_STRICT | Constraint::CHECK_MODE_FAIL_FAST);
            self::fail('The $ref must not be resolved');
        } catch (UnresolvableJsonPointerException $e) {
            self::assertSame(Constraint::CHECK_MODE_STRICT, $factory->getConfig());
        }
    }

    public function testANestedValidationReportsAllItsErrors(): void
    {
        $schemaStorage = new class() extends SchemaStorage {
            /** @var Factory */
            public $factory;
            /** @var int|null */
            public $nestedErrors;

            public function resolveRefSchema($refSchema, $resolveStack = [])
            {
                if (is_object($refSchema) && property_exists($refSchema, '$ref') && $this->nestedErrors === null) {
                    $data = json_decode('{"a": "x", "b": "y"}');
                    $schema = json_decode('{"$schema": "' . DraftIdentifiers::DRAFT_7 . '", "$id": "http://example.com/nested", "properties": {"a": {"type": "integer"}, "b": {"type": "integer"}}}');
                    $validator = new Validator($this->factory);
                    $validator->validate($data, $schema, Constraint::CHECK_MODE_STRICT);
                    $this->nestedErrors = count($validator->getErrors());
                }

                return parent::resolveRefSchema($refSchema, $resolveStack);
            }
        };
        $schemaStorage->factory = new Factory($schemaStorage);
        $data = 1;
        $schema = json_decode('{"$schema": "' . DraftIdentifiers::DRAFT_7 . '", "not": {"$ref": "#/definitions/a"}, "definitions": {"a": {"type": "string"}}}');

        $validator = new Validator($schemaStorage->factory);
        $validator->validate($data, $schema, Constraint::CHECK_MODE_STRICT);

        self::assertTrue($validator->isValid());
        self::assertSame(2, $schemaStorage->nestedErrors);
    }

    /**
     * The $ref cannot be resolved, so the validation throws if the rest of a failed schema is evaluated
     *
     * @dataProvider provideSchemasWithASkippedRest
     */
    public function testTheRestOfAFailedSchemaIsSkipped(string $dialect, string $schema): void
    {
        self::assertSame([], $this->validate($dialect, $schema, '{"a": 1}', Constraint::CHECK_MODE_STRICT));
    }

    /**
     * @return \Generator<string, array{string, string}>
     */
    public static function provideSchemasWithASkippedRest(): \Generator
    {
        $failing = '{"type": "string", "allOf": [{"$ref": "#/missing"}]}';
        foreach (self::provideDialects() as $dialectName => [$dialect]) {
            yield $dialectName . ': not' => [$dialect, '{"not": ' . $failing . '}'];
            yield $dialectName . ': nested in not' => [$dialect, '{"not": {"allOf": [' . $failing . ']}}'];
            yield $dialectName . ': anyOf' => [$dialect, '{"anyOf": [' . $failing . ', true]}'];
            yield $dialectName . ': oneOf' => [$dialect, '{"oneOf": [' . $failing . ', true]}'];
            if ($dialect !== DraftIdentifiers::DRAFT_6) {
                yield $dialectName . ': if' => [$dialect, '{"if": ' . $failing . ', "then": false}'];
            }
        }
    }

    /**
     * @dataProvider provideNestedKeywords
     */
    public function testTheCostOfInvalidDataDoesNotMultiplyWithTheDepth(string $dialect, string $keyword): void
    {
        $schemaStorage = new class() extends SchemaStorage {
            /** @var int */
            public $resolvedRefs = 0;

            public function resolveRefSchema($refSchema, $resolveStack = [])
            {
                if (is_object($refSchema) && property_exists($refSchema, '$ref')) {
                    $this->resolvedRefs++;
                }

                return parent::resolveRefSchema($refSchema, $resolveStack);
            }
        };
        $schema = json_decode('{"' . $keyword . '": [{"type": "null"}, {"type": "object", "properties": {"n": {"$ref": "#"}}}]}');
        $schema->{'$schema'} = $dialect;
        $data = 'invalid';
        $depth = 20;
        for ($i = 0; $i < $depth; $i++) {
            $data = (object) ['n' => $data];
        }

        (new Validator(new Factory($schemaStorage)))->validate($data, $schema, Constraint::CHECK_MODE_STRICT);

        // once to find out that the data is invalid and once to collect the errors
        self::assertSame(2 * $depth, $schemaStorage->resolvedRefs);
    }

    /**
     * @return \Generator<string, array{string, string}>
     */
    public static function provideNestedKeywords(): \Generator
    {
        foreach (self::provideDialects() as $dialectName => [$dialect]) {
            yield $dialectName . ': anyOf' => [$dialect, 'anyOf'];
            yield $dialectName . ': oneOf' => [$dialect, 'oneOf'];
        }
    }

    /**
     * @return \Generator<string, array{string, string, string, list<array{string, string}>}>
     */
    public static function provideCases(): \Generator
    {
        $cases = [
            'oneOf without a match' => [
                '{"oneOf": [{"type": "string"}, {"properties": {"a": {"type": "integer"}, "b": {"type": "integer"}}}]}',
                '{"a": "x", "b": "y"}',
                [['', 'type'], ['/a', 'type'], ['/b', 'type'], ['', 'oneOf']],
            ],
            'oneOf with two matches' => [
                '{"oneOf": [{"type": "object"}, {"properties": {"a": {"type": "string"}}}]}',
                '{"a": "x"}',
                [['', 'oneOf']],
            ],
            'anyOf without a match' => [
                '{"anyOf": [{"type": "string"}, {"items": {"type": "integer"}}]}',
                '["x", "y"]',
                [['', 'type'], ['/0', 'type'], ['/1', 'type'], ['', 'anyOf']],
            ],
            'not' => [
                '{"not": {"properties": {"a": {"type": "integer"}, "b": {"type": "integer"}}}}',
                '{"a": 1, "b": 2}',
                [['', 'not']],
            ],
            'several properties' => [
                '{"properties": {"a": {"type": "integer"}, "b": {"type": "integer"}}}',
                '{"a": "x", "b": "y"}',
                [['/a', 'type'], ['/b', 'type']],
            ],
            'keywords evaluated after not' => [
                '{"not": {"type": "string"}, "items": {"type": "integer"}, "minItems": 3}',
                '["x", "y"]',
                [['/0', 'type'], ['/1', 'type'], ['', 'minItems']],
            ],
            'allOf' => [
                '{"allOf": [{"type": "string"}, {"required": ["b"]}]}',
                '{"a": 1}',
                [['', 'allOf'], ['', 'type'], ['/b', 'required']],
            ],
            'several missing properties' => [
                '{"required": ["a", "b"]}',
                '{}',
                [['/a', 'required'], ['/b', 'required']],
            ],
            'several additional properties' => [
                '{"additionalProperties": {"type": "integer"}}',
                '{"a": "x", "b": "y"}',
                [['/a', 'type'], ['/b', 'type']],
            ],
            'nested oneOf' => [
                '{"properties": {"p": {"oneOf": [{"type": "integer"}, {"items": {"oneOf": [{"type": "string"}, {"type": "boolean"}]}}]}}}',
                '{"p": [1, "x", 2]}',
                [
                    ['/p', 'type'],
                    ['/p/0', 'type'], ['/p/0', 'type'], ['/p/0', 'oneOf'],
                    ['/p/2', 'type'], ['/p/2', 'type'], ['/p/2', 'oneOf'],
                    ['/p', 'oneOf'],
                ],
            ],
        ];

        foreach (self::provideDialects() as $dialectName => [$dialect]) {
            foreach ($cases as $caseName => [$schema, $data, $expectedErrors]) {
                yield $dialectName . ': ' . $caseName => [$dialect, $schema, $data, $expectedErrors];
            }
        }

        foreach (['Draft-07' => DraftIdentifiers::DRAFT_7, 'Draft 2019-09' => DraftIdentifiers::DRAFT_2019_09] as $dialectName => $dialect) {
            yield $dialectName . ': if' => [
                $dialect,
                '{"if": {"properties": {"a": {"type": "integer"}, "b": {"type": "integer"}}}, "then": {"required": ["c"]}, "else": {"required": ["d"]}}',
                '{"a": "x", "b": "y"}',
                [['/d', 'required']],
            ];
            yield $dialectName . ': then with several errors' => [
                $dialect,
                '{"if": {"required": ["a"]}, "then": {"properties": {"a": {"type": "integer"}, "b": {"type": "integer"}}}}',
                '{"a": "x", "b": "y"}',
                [['/a', 'type'], ['/b', 'type']],
            ];
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideDialects(): array
    {
        return [
            'Draft-06' => [DraftIdentifiers::DRAFT_6],
            'Draft-07' => [DraftIdentifiers::DRAFT_7],
            'Draft 2019-09' => [DraftIdentifiers::DRAFT_2019_09],
        ];
    }

    /**
     * @return list<array{string, string}>
     */
    private function validate(string $dialect, string $schema, string $data, int $checkMode): array
    {
        $decodedSchema = json_decode($schema);
        $decodedSchema->{'$schema'} = $dialect;
        $decodedData = json_decode($data);

        $validator = new Validator();
        $validator->validate($decodedData, $decodedSchema, $checkMode);

        return array_map(static function (array $error): array {
            return [$error['pointer'], $error['constraint']['name']];
        }, $validator->getErrors());
    }
}
