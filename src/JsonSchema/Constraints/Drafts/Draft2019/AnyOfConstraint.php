<?php

declare(strict_types=1);

namespace JsonSchema\Constraints\Drafts\Draft2019;

use JsonSchema\ConstraintError;
use JsonSchema\Constraints\ConstraintInterface;
use JsonSchema\Entity\ErrorBagProxy;
use JsonSchema\Entity\JsonPointer;
use JsonSchema\Tool\SubschemaMatcher;

class AnyOfConstraint implements ConstraintInterface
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
        if (!property_exists($schema, 'anyOf')) {
            return;
        }

        $errors = [];
        foreach ($schema->anyOf as $anyOfSchema) {
            if ($this->matchesSubschema($value, $anyOfSchema, $path, $i, $errors)) {
                $this->errorBag()->reset();

                return;
            }

            $this->addErrors($errors);
        }

        $this->addError(ConstraintError::ANY_OF(), $path);
    }
}
