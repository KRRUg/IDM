<?php

namespace App\Request;

use Symfony\Bridge\Doctrine\ArgumentResolver\EntityValueResolver;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsTargetedValueResolver;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;
use Symfony\Component\Serializer\Exception\ExceptionInterface as SerializerException;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Resolves arguments marked with #[MapRequestBody].
 */
#[AsTargetedValueResolver]
final class RequestBodyValueResolver implements ValueResolverInterface
{
    public function __construct(
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
        #[Autowire(service: 'doctrine.orm.entity_value_resolver')]
        private readonly EntityValueResolver $entityValueResolver,
    ) {
    }

    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        /** @var MapRequestBody|null $attribute */
        $attribute = $argument->getAttributesOfType(MapRequestBody::class, ArgumentMetadata::IS_INSTANCEOF)[0] ?? null;
        if (null === $attribute) {
            return [];
        }

        $type = $argument->getType();
        if (null === $type || !class_exists($type)) {
            throw new \LogicException(sprintf('Could not resolve the "$%s" argument: #[MapRequestBody] requires a class type.', $argument->getName()));
        }

        $context = $attribute->deserializationContext;
        if (null !== $attribute->populate) {
            $context[AbstractNormalizer::OBJECT_TO_POPULATE] = $this->loadEntity($request, $argument, $attribute);
        }

        $format = $request->getContentTypeFormat();
        if (null === $format) {
            throw new UnsupportedMediaTypeHttpException();
        }

        try {
            $object = $this->serializer->deserialize($request->getContent(), $type, $format, $context);
        } catch (SerializerException $e) {
            throw new BadRequestHttpException($e->getMessage(), $e);
        }

        if ($attribute->validate) {
            $request->attributes->set(
                MapRequestBody::VALIDATION_ERRORS_ATTRIBUTE,
                $this->validator->validate($object, null, $attribute->validationGroups),
            );
        }

        return [$object];
    }

    private function loadEntity(Request $request, ArgumentMetadata $argument, MapRequestBody $attribute): object
    {
        $entityArgument = new ArgumentMetadata(
            $argument->getName(),
            $argument->getType(),
            false,
            false,
            null,
            false,
            [$attribute->populate],
        );

        foreach ($this->entityValueResolver->resolve($request, $entityArgument) as $entity) {
            return $entity;
        }

        throw new \LogicException(sprintf('Could not load the entity to populate for the "$%s" argument.', $argument->getName()));
    }
}
