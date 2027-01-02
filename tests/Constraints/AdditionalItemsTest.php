<?php

declare(strict_types=1);

namespace JsonSchema\Tests\Constraints;

use JsonSchema\Constraints\Constraint;
use JsonSchema\DraftIdentifiers;
use JsonSchema\Validator;

class AdditionalItemsTest extends VeryBaseTestCase
{
    /**
     * @dataProvider itemsProvider
     */
    public function testAdditionalItemsOnlyAppliesToAnArrayOfSchemas(string $draft, string $keywords, string $input, bool $expectedValid): void
    {
        $schema = json_decode(sprintf('{"$schema": "%s", %s}', $draft, $keywords), false);
        $value = json_decode($input, false);

        $validator = new Validator();
        $validator->validate($value, $schema, Constraint::CHECK_MODE_STRICT);

        self::assertSame($expectedValid, $validator->isValid(), print_r($validator->getErrors(), true));
    }

    public function itemsProvider(): \Generator
    {
        $drafts = [
            'Draft 6' => DraftIdentifiers::DRAFT_6,
            'Draft 7' => DraftIdentifiers::DRAFT_7,
            'Draft 2019-09' => DraftIdentifiers::DRAFT_2019_09,
        ];
        foreach ($drafts as $name => $draft) {
            yield $name . ': ignored when items is true' => [$draft, '"items": true, "additionalItems": false', '[1]', true];
            yield $name . ': ignored when items is false, empty array' => [$draft, '"items": false, "additionalItems": {}', '[]', true];
            yield $name . ': ignored when items is false' => [$draft, '"items": false, "additionalItems": {}', '[1]', false];
            yield $name . ': ignored when items is a schema' => [$draft, '"items": {}, "additionalItems": false', '[1]', true];
            yield $name . ': ignored without items' => [$draft, '"additionalItems": {"type": "string"}', '[1]', true];
            yield $name . ': not allowed after the array of schemas' => [$draft, '"items": [{}], "additionalItems": false', '[1, 2]', false];
            yield $name . ': not matching after the array of schemas' => [$draft, '"items": [{}], "additionalItems": {"type": "string"}', '[1, 2]', false];
            yield $name . ': matching after the array of schemas' => [$draft, '"items": [{}], "additionalItems": {"type": "string"}', '[1, "a"]', true];
        }
    }
}
