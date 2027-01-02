<?php

declare(strict_types=1);

namespace JsonSchema\Tool;

use JsonSchema\Entity\JsonPointer;
use JsonSchema\Exception\ValidationException;

/**
 * For constraints that only need to know whether a value matches a subschema, such as oneOf or not
 *
 * @internal
 */
trait SubschemaMatcher
{
    /**
     * A mismatch does not make the data invalid by itself, so it never throws, not even with CHECK_MODE_EXCEPTIONS
     *
     * @param mixed                            $value
     * @param mixed                            $schema
     * @param mixed                            $i
     * @param array<int, array<string, mixed>> $errors Set to the errors of the subschema, which are not available
     *                                                 with CHECK_MODE_EXCEPTIONS
     */
    private function matchesSubschema($value, $schema, ?JsonPointer $path = null, $i = null, array &$errors = []): bool
    {
        $errors = [];
        $schemaConstraint = $this->factory->createInstanceFor('schema');

        try {
            $schemaConstraint->check($value, $schema, $path, $i);
        } catch (ValidationException $e) {
            return false;
        }

        $errors = $schemaConstraint->getErrors();

        return $schemaConstraint->isValid();
    }
}
