<?php

declare(strict_types=1);

namespace JsonSchema\Constraints\Drafts\Draft2019;

use JsonSchema\ConstraintError;
use JsonSchema\Constraints\ConstraintInterface;
use JsonSchema\Entity\ErrorBagProxy;
use JsonSchema\Entity\JsonPointer;
use JsonSchema\Tool\SubschemaMatcher;

class OneOfConstraint implements ConstraintInterface
{
    use ErrorBagProxy;
    use SubschemaMatcher;

    /** @var Factory */
    private $factory;

    public function __construct(?Factory $factory = null)
    {
        $this->factory = $factory ?: new Factory();
        $this->initialiseErrorBag($this->factory);
    }

    public function check(&$value, $schema = null, ?JsonPointer $path = null, $i = null): void
    {
        if (!property_exists($schema, 'oneOf')) {
            return;
        }

        $matchedSchema = 0;
        $errors = [];
        foreach ($schema->oneOf as $oneOfSchema) {
            if ($this->matchesSubschema($value, $oneOfSchema, $path, $i, $errors)) {
                $matchedSchema++;
                continue;
            }

            $this->addErrors($errors);
        }

        if ($matchedSchema !== 1) {
            $this->addError(ConstraintError::ONE_OF(), $path);
        } else {
            $this->errorBag()->reset();
        }
    }
}
