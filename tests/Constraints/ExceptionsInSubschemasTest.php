<?php

declare(strict_types=1);

namespace JsonSchema\Tests\Constraints;

use JsonSchema\Constraints\Constraint;
use JsonSchema\DraftIdentifiers;
use JsonSchema\Exception\ValidationException;
use JsonSchema\Validator;

/**
 * A subschema that only decides whether another keyword applies may fail without the data being invalid,
 * so CHECK_MODE_EXCEPTIONS must not throw for it
 */
class ExceptionsInSubschemasTest extends VeryBaseTestCase
{
    /**
     * @dataProvider validProvider
     */
    public function testValidDataDoesNotThrow(string $draft, int $checkMode, string $schema, string $data): void
    {
        $validator = new Validator();
        $value = json_decode($data, false);

        $validator->validate($value, $this->schema($draft, $schema), $checkMode | Constraint::CHECK_MODE_EXCEPTIONS);

        self::assertTrue($validator->isValid());
    }

    /**
     * @dataProvider invalidProvider
     */
    public function testInvalidDataThrows(string $draft, int $checkMode, string $schema, string $data, string $message): void
    {
        $validator = new Validator();
        $value = json_decode($data, false);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($message);

        $validator->validate($value, $this->schema($draft, $schema), $checkMode | Constraint::CHECK_MODE_EXCEPTIONS);
    }

    public function validProvider(): \Generator
    {
        foreach ($this->strictDrafts() as $name => $draft) {
            yield $name . ': second branch of oneOf matches' => [$draft, Constraint::CHECK_MODE_STRICT, '{"oneOf": [{"type": "string"}, {"type": "integer"}]}', '1'];
            yield $name . ': not' => [$draft, Constraint::CHECK_MODE_STRICT, '{"not": {"type": "string"}}', '1'];
            yield $name . ': second item matches contains' => [$draft, Constraint::CHECK_MODE_STRICT, '{"contains": {"type": "integer"}}', '["a", 1]'];
            yield $name . ': nested' => [$draft, Constraint::CHECK_MODE_STRICT, '{"not": {"oneOf": [{"type": "string"}, {"not": {"minimum": 5}}]}}', '7'];
        }
        foreach (['Draft 7' => DraftIdentifiers::DRAFT_7, 'Draft 2019-09' => DraftIdentifiers::DRAFT_2019_09] as $name => $draft) {
            yield $name . ': if does not match' => [$draft, Constraint::CHECK_MODE_STRICT, '{"if": {"type": "string"}, "then": false, "else": {"minimum": 0}}', '1'];
        }

        $draft = DraftIdentifiers::DRAFT_2019_09;
        yield 'Draft 2019-09: minContains of 0' => [$draft, Constraint::CHECK_MODE_STRICT, '{"contains": {"type": "integer"}, "minContains": 0}', '["a"]'];
        yield 'Draft 2019-09: unevaluatedProperties' => [$draft, Constraint::CHECK_MODE_STRICT, '{"anyOf": [{"properties": {"a": {"type": "string"}}}, {"properties": {"a": {"type": "integer"}}}], "unevaluatedProperties": false}', '{"a": 1}'];
        yield 'Draft 2019-09: unevaluatedItems' => [$draft, Constraint::CHECK_MODE_STRICT, '{"anyOf": [{"items": [{"type": "string"}]}, {"items": [{"type": "integer"}]}], "unevaluatedItems": false}', '[1]'];

        yield 'Draft 4: not' => [DraftIdentifiers::DRAFT_4, Constraint::CHECK_MODE_NORMAL, '{"not": {"type": "string"}}', '1'];
        yield 'Draft 3: disallow' => [DraftIdentifiers::DRAFT_3, Constraint::CHECK_MODE_NORMAL, '{"disallow": ["string", {"type": "object"}]}', '1'];
        yield 'Draft 3: second schema of type matches' => [DraftIdentifiers::DRAFT_3, Constraint::CHECK_MODE_NORMAL, '{"type": [{"type": "string"}, {"type": "integer"}]}', '1'];
    }

    public function invalidProvider(): \Generator
    {
        foreach ($this->strictDrafts() as $name => $draft) {
            yield $name . ': no branch of oneOf matches' => [$draft, Constraint::CHECK_MODE_STRICT, '{"oneOf": [{"type": "string"}, {"type": "integer"}]}', 'null', 'Failed to match exactly one schema'];
            yield $name . ': more branches of oneOf match' => [$draft, Constraint::CHECK_MODE_STRICT, '{"oneOf": [{"type": "string"}, {"type": "integer"}, {"minimum": 0}]}', '1', 'Failed to match exactly one schema'];
            yield $name . ': not' => [$draft, Constraint::CHECK_MODE_STRICT, '{"not": {"type": "string"}}', '"a"', 'Matched a schema which it should not'];
        }
        yield 'Draft 6: contains' => [DraftIdentifiers::DRAFT_6, Constraint::CHECK_MODE_STRICT, '{"contains": {"type": "integer"}}', '["a"]', 'contain'];
        yield 'Draft 7: else' => [DraftIdentifiers::DRAFT_7, Constraint::CHECK_MODE_STRICT, '{"if": {"type": "string"}, "else": {"minimum": 5}}', '1', 'Must have a minimum value'];
        yield 'Draft 4: not' => [DraftIdentifiers::DRAFT_4, Constraint::CHECK_MODE_NORMAL, '{"not": {"type": "string"}}', '"a"', 'Matched a schema which it should not'];
        yield 'Draft 3: disallow' => [DraftIdentifiers::DRAFT_3, Constraint::CHECK_MODE_NORMAL, '{"disallow": "string"}', '"a"', 'Disallowed value was matched'];
        yield 'Draft 3: no schema of type matches' => [DraftIdentifiers::DRAFT_3, Constraint::CHECK_MODE_NORMAL, '{"type": [{"type": "string"}, {"type": "integer"}]}', 'null', 'NULL value found'];
    }

    /**
     * @return array<string, string>
     */
    private function strictDrafts(): array
    {
        return [
            'Draft 6' => DraftIdentifiers::DRAFT_6,
            'Draft 7' => DraftIdentifiers::DRAFT_7,
            'Draft 2019-09' => DraftIdentifiers::DRAFT_2019_09,
        ];
    }

    private function schema(string $draft, string $schema): object
    {
        $decoded = json_decode($schema, false);
        $decoded->{'$schema'} = $draft;

        return $decoded;
    }
}
