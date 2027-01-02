<?php

declare(strict_types=1);

namespace JsonSchema\Constraints\Drafts\Draft2019;

class Factory extends \JsonSchema\Constraints\Factory
{
    /**
     * @var array<string, class-string>
     */
    protected $constraintMap = [
        'schema' => Draft2019Constraint::class,
        'additionalProperties' => AdditionalPropertiesConstraint::class,
        'unevaluatedProperties' => UnevaluatedPropertiesConstraint::class,
        'unevaluatedItems' => UnevaluatedItemsConstraint::class,
        'additionalItems' => AdditionalItemsConstraint::class,
        'dependentSchemas' => DependentSchemasConstraint::class,
        'dependentRequired' => DependentRequiredConstraint::class,
        'dependencies' => DependenciesConstraint::class,
        'type' => TypeConstraint::class,
        'const' => ConstConstraint::class,
        'enum' => EnumConstraint::class,
        'uniqueItems' => UniqueItemsConstraint::class,
        'minItems' => MinItemsConstraint::class,
        'minProperties' => MinPropertiesConstraint::class,
        'maxProperties' => MaxPropertiesConstraint::class,
        'minimum' => MinimumConstraint::class,
        'maximum' => MaximumConstraint::class,
        'exclusiveMinimum' => ExclusiveMinimumConstraint::class,
        'minLength' => MinLengthConstraint::class,
        'maxLength' => MaxLengthConstraint::class,
        'maxItems' => MaxItemsConstraint::class,
        'exclusiveMaximum' => ExclusiveMaximumConstraint::class,
        'multipleOf' => MultipleOfConstraint::class,
        'required' => RequiredConstraint::class,
        'format' => FormatConstraint::class,
        'anyOf' => AnyOfConstraint::class,
        'allOf' => AllOfConstraint::class,
        'oneOf' => OneOfConstraint::class,
        'not' => NotConstraint::class,
        'ifThenElse' => IfThenElseConstraint::class,
        'contains' => ContainsConstraint::class,
        'propertyNames' => PropertiesNamesConstraint::class,
        'patternProperties' => PatternPropertiesConstraint::class,
        'pattern' => PatternConstraint::class,
        'properties' => PropertiesConstraint::class,
        'items' => ItemsConstraint::class,
        'ref' => RefConstraint::class,
        'recursiveRef' => RecursiveRefConstraint::class,
        'content' => ContentConstraint::class,
    ];

    /** @var DynamicScope|null */
    private $dynamicScope;

    public function getDynamicScope(): DynamicScope
    {
        if ($this->dynamicScope === null) {
            $this->dynamicScope = new DynamicScope();
        }

        return $this->dynamicScope;
    }

    public function setDynamicScope(DynamicScope $dynamicScope): void
    {
        $this->dynamicScope = $dynamicScope;
    }

    /**
     * Enters the schema resource that starts at the schema, which is the root schema or a schema with an $id
     *
     * @return bool whether a resource was entered and has to be left again
     */
    public function enterResource(object $schema): bool
    {
        if (!$this->getDynamicScope()->isEmpty() && (!property_exists($schema, '$id') || !is_string($schema->{'$id'}))) {
            return false;
        }

        return $this->enter($schema);
    }

    /**
     * Enters the schema resource a $ref points into. A target with an $id is a resource on its own,
     * which is entered when the target is evaluated.
     *
     * @param mixed $refSchema the resolved target of the $ref
     *
     * @return bool whether a resource was entered and has to be left again
     */
    public function enterReferencedResource(string $reference, $refSchema): bool
    {
        if (!is_object($refSchema) || property_exists($refSchema, '$id')) {
            return false;
        }

        try {
            $resource = $this->getSchemaStorage()->getSchema(explode('#', $reference, 2)[0]);
        } catch (\Exception $e) {
            // a schema storage with its own resolving of references does not have to know the document
            return false;
        }

        return is_object($resource) && $this->enter($resource);
    }

    private function enter(object $resource): bool
    {
        $dynamicScope = $this->getDynamicScope();
        if ($resource === ($dynamicScope->getResources()[0] ?? null)) {
            return false;
        }

        $dynamicScope->enter($resource);

        return true;
    }

    /**
     * Resolve a $recursiveRef. Its initial target is resolved like a $ref, and when that target
     * declares "$recursiveAnchor": true, the outermost schema resource of the dynamic scope that
     * declares it as well is used instead.
     *
     * @see https://json-schema.org/draft/2019-09/json-schema-core#rfc.section.8.2.4.2.2
     *
     * @return mixed
     */
    public function resolveRecursiveRef(string $reference)
    {
        $refSchema = $this->getSchemaStorage()->resolveRef($reference);
        if (!$this->hasRecursiveAnchor($refSchema)) {
            return $refSchema;
        }

        foreach ($this->getDynamicScope()->getResources() as $resource) {
            if ($this->hasRecursiveAnchor($resource)) {
                $refSchema = $resource;
            }
        }

        return $refSchema;
    }

    /**
     * @param mixed $schema
     */
    private function hasRecursiveAnchor($schema): bool
    {
        return is_object($schema) && property_exists($schema, '$recursiveAnchor') && $schema->{'$recursiveAnchor'} === true;
    }
}
