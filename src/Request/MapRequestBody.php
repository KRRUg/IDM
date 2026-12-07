<?php

namespace App\Request;

use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpKernel\Attribute\ValueResolver;

/**
 * Deserializes the request body into the controller argument and validates it.
 *
 * Replaces FOSRestBundle's "fos_rest.request_body" ParamConverter (SensioFrameworkExtraBundle):
 * validation errors are not thrown but stored in the request attribute "validationErrors",
 * so they can be injected as `ConstraintViolationListInterface $validationErrors`
 * (declare that argument after the body argument).
 */
#[\Attribute(\Attribute::TARGET_PARAMETER)]
final class MapRequestBody extends ValueResolver
{
    public const VALIDATION_ERRORS_ATTRIBUTE = 'validationErrors';

    /**
     * @param array         $deserializationContext context passed to the serializer
     * @param string[]|null $validationGroups       null validates the "Default" group
     * @param MapEntity|null $populate              load this entity first and deserialize the body into it
     *                                              (e.g. for PATCH), 404 if it does not exist
     */
    public function __construct(
        public readonly array $deserializationContext = [],
        public readonly ?array $validationGroups = null,
        public readonly ?MapEntity $populate = null,
        public readonly bool $validate = true,
        string $resolver = RequestBodyValueResolver::class,
    ) {
        parent::__construct($resolver);
    }
}
