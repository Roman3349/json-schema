<?php

declare(strict_types=1);

namespace JsonSchema\Tests\Constraints\Drafts\Draft2019;

use JsonSchema\Constraints\Constraint;
use JsonSchema\Constraints\Factory;
use JsonSchema\DraftIdentifiers;
use JsonSchema\Exception\UnresolvableJsonPointerException;
use JsonSchema\SchemaStorage;
use JsonSchema\Tests\Constraints\BaseTestCase;
use JsonSchema\Validator;

class RecursiveRefTest extends BaseTestCase
{
    protected $schemaSpec = DraftIdentifiers::DRAFT_2019_09;

    public function getInvalidTests(): \Generator
    {
        yield 'without $recursiveAnchor it works like $ref' => [
            '{"foo":{"bar":false}}',
            '{
                "$schema":"' . DraftIdentifiers::DRAFT_2019_09 . '",
                "properties":{"foo":{"$recursiveRef":"#"}},
                "additionalProperties":false
            }',
            Constraint::CHECK_MODE_STRICT,
        ];

        yield 'recursion uses the outermost schema with $recursiveAnchor' => [
            '{"name":"root","children":[{"children":[]}]}',
            $this->getExtendedTreeSchema(true, true),
            Constraint::CHECK_MODE_STRICT,
        ];

        yield 'recursion uses the root schema with $recursiveAnchor and without $id' => [
            '{"name":"root","children":[{"children":[]}]}',
            '{
                "$schema":"' . DraftIdentifiers::DRAFT_2019_09 . '",
                "$recursiveAnchor":true,
                "allOf":[{"$ref":"http://example.com/recursive-ref/tree.json"}],
                "required":["name"],
                "$defs":{"tree":' . $this->getTreeSchema() . '}
            }',
            Constraint::CHECK_MODE_STRICT,
        ];

        yield 'recursion skips schemas without $recursiveAnchor in between' => [
            '{"name":"root","children":[{"children":[]}]}',
            '{
                "$schema":"' . DraftIdentifiers::DRAFT_2019_09 . '",
                "$id":"http://example.com/recursive-ref/root.json",
                "$recursiveAnchor":true,
                "allOf":[{"$ref":"between.json"}],
                "required":["name"],
                "$defs":{
                    "between":{"$id":"between.json","allOf":[{"$ref":"tree.json"}]},
                    "tree":' . $this->getTreeSchema() . '
                }
            }',
            Constraint::CHECK_MODE_STRICT,
        ];

        yield 'recursion uses the schema with $recursiveAnchor whose part is referenced' => [
            '{"name":"root","children":[{"children":[]}]}',
            '{
                "$schema":"' . DraftIdentifiers::DRAFT_2019_09 . '",
                "$ref":"http://example.com/recursive-ref/named-tree.json#/$defs/node",
                "$defs":{
                    "namedTree":{
                        "$id":"http://example.com/recursive-ref/named-tree.json",
                        "$recursiveAnchor":true,
                        "required":["name"],
                        "$defs":{"node":{"allOf":[{"$ref":"tree.json"}]}}
                    },
                    "tree":{
                        "$id":"http://example.com/recursive-ref/tree.json",
                        "$recursiveAnchor":true,
                        "properties":{"children":{"items":{"$recursiveRef":"#"}}}
                    }
                }
            }',
            Constraint::CHECK_MODE_STRICT,
        ];
    }

    public function testSchemaStorageWithItsOwnResolvingOfReferences(): void
    {
        $schemaStorage = new class() extends SchemaStorage {
            public function resolveRef(string $ref, $resolveStack = [])
            {
                return strpos($ref, 'app://name') === 0 ? (object) ['type' => 'string'] : parent::resolveRef($ref, $resolveStack);
            }
        };
        $validator = new Validator(new Factory($schemaStorage));
        $data = 5;
        $schema = json_decode('{"$schema":"' . DraftIdentifiers::DRAFT_2019_09 . '","$ref":"app://name"}');

        $validator->validate($data, $schema, Constraint::CHECK_MODE_STRICT);

        self::assertSame(['type'], array_column(array_column($validator->getErrors(), 'constraint'), 'name'));
    }

    public function testUnresolvableRecursiveRefThrows(): void
    {
        $data = json_decode('{"a":1}');
        $schema = json_decode('{"$schema":"' . DraftIdentifiers::DRAFT_2019_09 . '","properties":{"a":{"$recursiveRef":"#/nope"}}}');

        $this->expectException(UnresolvableJsonPointerException::class);

        (new Validator())->validate($data, $schema, Constraint::CHECK_MODE_STRICT);
    }

    public function getValidTests(): \Generator
    {
        yield 'unevaluatedProperties uses the schemas entered through $ref' => [
            '{"a":1}',
            '{
                "$schema":"' . DraftIdentifiers::DRAFT_2019_09 . '",
                "$ref":"http://example.com/recursive-ref/outer.json#/$defs/part",
                "unevaluatedProperties":false,
                "$defs":{
                    "outer":{
                        "$id":"http://example.com/recursive-ref/outer.json",
                        "$recursiveAnchor":true,
                        "properties":{"a":true},
                        "$defs":{"part":{"allOf":[{"$ref":"inner.json#/$defs/self"}]}}
                    },
                    "inner":{
                        "$id":"http://example.com/recursive-ref/inner.json",
                        "$recursiveAnchor":true,
                        "$defs":{"self":{"$recursiveRef":"#"}}
                    }
                }
            }',
            Constraint::CHECK_MODE_STRICT,
        ];

        yield 'unevaluatedItems uses the schemas entered through $ref' => [
            '[1]',
            '{
                "$schema":"' . DraftIdentifiers::DRAFT_2019_09 . '",
                "$ref":"http://example.com/recursive-ref/outer.json#/$defs/part",
                "unevaluatedItems":false,
                "$defs":{
                    "outer":{
                        "$id":"http://example.com/recursive-ref/outer.json",
                        "$recursiveAnchor":true,
                        "$defs":{"part":{"allOf":[{"$ref":"inner.json#/$defs/items"}]}}
                    },
                    "inner":{
                        "$id":"http://example.com/recursive-ref/inner.json",
                        "$recursiveAnchor":true,
                        "type":"string",
                        "$defs":{"items":{"anyOf":[{"items":[true],"$recursiveRef":"#"}]}}
                    }
                }
            }',
            Constraint::CHECK_MODE_STRICT,
        ];

        yield 'without $recursiveAnchor it works like $ref' => [
            '{"foo":{"foo":false}}',
            '{
                "$schema":"' . DraftIdentifiers::DRAFT_2019_09 . '",
                "properties":{"foo":{"$recursiveRef":"#"}},
                "additionalProperties":false
            }',
            Constraint::CHECK_MODE_STRICT,
        ];

        yield 'recursion uses the outermost schema with $recursiveAnchor' => [
            '{"name":"root","children":[{"name":"child","children":[]}]}',
            $this->getExtendedTreeSchema(true, true),
            Constraint::CHECK_MODE_STRICT,
        ];

        yield 'recursion stays in the initial target without $recursiveAnchor' => [
            '{"name":"root","children":[{"children":[]}]}',
            $this->getExtendedTreeSchema(true, false),
            Constraint::CHECK_MODE_STRICT,
        ];

        yield 'recursion stays in the initial target when the outer schema has no $recursiveAnchor' => [
            '{"name":"root","children":[{"children":[]}]}',
            $this->getExtendedTreeSchema(false, true),
            Constraint::CHECK_MODE_STRICT,
        ];

        yield 'recursion ignores a schema with $recursiveAnchor which is not evaluated anymore' => [
            '{"name":"root","children":[{"children":[]}]}',
            '{
                "$schema":"' . DraftIdentifiers::DRAFT_2019_09 . '",
                "allOf":[
                    {"$id":"http://example.com/recursive-ref/named.json","$recursiveAnchor":true,"required":["name"]},
                    {"$ref":"http://example.com/recursive-ref/tree.json"}
                ],
                "$defs":{"tree":' . $this->getTreeSchema() . '}
            }',
            Constraint::CHECK_MODE_STRICT,
        ];

        yield 'unevaluatedProperties of the target of $recursiveRef evaluates the properties' => [
            '{"name":"root"}',
            '{
                "$schema":"' . DraftIdentifiers::DRAFT_2019_09 . '",
                "$ref":"http://example.com/recursive-ref/strings.json#/$defs/self",
                "unevaluatedProperties":false,
                "$defs":{
                    "strings":{
                        "$id":"http://example.com/recursive-ref/strings.json",
                        "unevaluatedProperties":{"type":"string"},
                        "$defs":{"self":{"$recursiveRef":"#"}}
                    }
                }
            }',
            Constraint::CHECK_MODE_STRICT,
        ];
    }

    /**
     * A tree whose children are evaluated through $recursiveRef, extended by an outer schema
     * which requires a name.
     */
    private function getExtendedTreeSchema(bool $outerAnchor, bool $treeAnchor): string
    {
        return '{
            "$schema":"' . DraftIdentifiers::DRAFT_2019_09 . '",
            "$id":"http://example.com/recursive-ref/strict-tree.json",
            "$recursiveAnchor":' . json_encode($outerAnchor) . ',
            "allOf":[{"$ref":"tree.json"}],
            "required":["name"],
            "$defs":{
                "tree":{
                    "$id":"tree.json",
                    "$recursiveAnchor":' . json_encode($treeAnchor) . ',
                    "type":"object",
                    "properties":{
                        "children":{"type":"array","items":{"$recursiveRef":"#"}}
                    }
                }
            }
        }';
    }

    private function getTreeSchema(): string
    {
        return '{
            "$id":"http://example.com/recursive-ref/tree.json",
            "$recursiveAnchor":true,
            "type":"object",
            "properties":{
                "children":{"type":"array","items":{"$recursiveRef":"#"}}
            }
        }';
    }
}
