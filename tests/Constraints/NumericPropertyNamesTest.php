<?php

declare(strict_types=1);

namespace JsonSchema\Tests\Constraints;

use JsonSchema\Constraints\Constraint;
use JsonSchema\DraftIdentifiers;
use JsonSchema\Validator;

/**
 * PHP turns numeric names into integer keys when an object is converted to an array
 */
class NumericPropertyNamesTest extends VeryBaseTestCase
{
    /**
     * @dataProvider numericNamesProvider
     */
    public function testNumericNamesAreTreatedAsStrings(string $draft, string $keywords, string $input, bool $expectedValid): void
    {
        $schema = json_decode(sprintf('{"$schema": "%s", %s}', $draft, $keywords), false);
        $value = json_decode($input, false);

        $validator = new Validator();
        $validator->validate($value, $schema, Constraint::CHECK_MODE_STRICT);

        self::assertSame($expectedValid, $validator->isValid(), print_r($validator->getErrors(), true));
    }

    public function numericNamesProvider(): \Generator
    {
        $drafts = [
            'Draft 6' => DraftIdentifiers::DRAFT_6,
            'Draft 7' => DraftIdentifiers::DRAFT_7,
            'Draft 2019-09' => DraftIdentifiers::DRAFT_2019_09,
        ];
        foreach ($drafts as $name => $draft) {
            yield $name . ': additionalProperties, matching pattern' => [$draft, '"patternProperties": {"1": {}}, "additionalProperties": false', '{"10": 1}', true];
            yield $name . ': additionalProperties, other pattern' => [$draft, '"patternProperties": {"1": {}}, "additionalProperties": false', '{"2": 1}', false];
        }

        $draft = DraftIdentifiers::DRAFT_2019_09;
        yield 'unevaluatedProperties, matching pattern' => [$draft, '"patternProperties": {"1": {}}, "unevaluatedProperties": false', '{"10": 1}', true];
        yield 'unevaluatedProperties, other pattern' => [$draft, '"patternProperties": {"1": {}}, "unevaluatedProperties": false', '{"2": 1}', false];
        yield 'unevaluatedProperties, evaluated by additionalProperties' => [$draft, '"allOf": [{"additionalProperties": {"type": "integer"}}], "unevaluatedProperties": false', '{"1": 1}', true];
        yield 'unevaluatedProperties, not matching additionalProperties' => [$draft, '"anyOf": [{"additionalProperties": {"type": "integer"}}, true], "unevaluatedProperties": false', '{"1": "a"}', false];
    }
}
