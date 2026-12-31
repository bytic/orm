<?php

declare(strict_types=1);

namespace Nip\Records\Symfony\HttpKernel;

use LogicException;
use Nip\Records\AbstractModels\Record;
use Nip\Records\AbstractModels\RecordManager;
use Nip\Records\Locator\Exceptions\InvalidModelException;
use Nip\Records\Locator\ModelLocator;
use Nip\Records\Query\StringLiteral;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Loads the records that a controller asks for: show(Post $post) for the route /posts/{id} or /posts/{slug:post}.
 */
class RecordValueResolver implements ValueResolverInterface
{
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        $class = $argument->getType();
        if (
            $argument->isVariadic()
            || !is_string($class)
            || !is_subclass_of($class, Record::class)
            || is_object($request->attributes->get($argument->getName()))
        ) {
            return [];
        }

        $options = $argument->getAttributesOfType(MapRecord::class)[0] ?? new MapRecord();
        if ($options->manager === null && !(new \ReflectionClass($class))->isInstantiable()) {
            return [];
        }
        try {
            $manager = $options->manager === null
                ? (new $class())->getManager()
                : ModelLocator::get($options->manager);
        } catch (InvalidModelException $exception) {
            if ($options->manager !== null) {
                throw $exception;
            }

            return [];
        }

        $criteria = $this->getCriteria($request, $argument->getName(), $options, $manager);
        if (!$criteria) {
            return [];
        }

        $record = $this->find($manager, $criteria);
        if ($record instanceof $class) {
            return [$record];
        }
        if ($argument->isNullable()) {
            return [null];
        }

        throw new NotFoundHttpException($options->message ?? sprintf('"%s" object not found.', $class));
    }

    /**
     * @return array<string, mixed>|null the fields and their values, or null when the route does not have them
     */
    private function getCriteria(Request $request, string $name, MapRecord $options, RecordManager $manager): ?array
    {
        $attributes = $request->attributes;
        if ($options->mapping !== null) {
            $criteria = [];
            foreach ($options->mapping as $parameter => $field) {
                if ($attributes->get($parameter) === null) {
                    return null;
                }
                $criteria[$field] = $attributes->get($parameter);
            }

            return $criteria;
        }

        if ($options->id === null) {
            // /posts/{slug:post}, which Symfony's router can already have put together
            if (is_array($attributes->get($name))) {
                return $attributes->get($name);
            }
            $criteria = [];
            foreach ((array) $attributes->get('_route_mapping') as $parameter => $target) {
                [$argument, $field] = is_array($target) ? $target : [$target, $parameter];
                $value = $attributes->get($parameter) ?? $attributes->get($name);
                if ($argument === $name && $value !== null) {
                    $criteria[$field] = $value;
                }
            }
            if ($criteria) {
                return $criteria;
            }
        }

        $primaryKey = $manager->getPrimaryKey();
        $id = $options->id === null
            ? $attributes->get($name) ?? $attributes->get('id')
            : $attributes->get($options->id);

        return is_string($primaryKey) && $id !== null ? [$primaryKey => $id] : null;
    }

    private function find(RecordManager $manager, array $criteria): ?Record
    {
        $where = [];
        foreach ($criteria as $field => $value) {
            if (!$manager->hasField($field)) {
                throw new LogicException(sprintf('The table "%s" has no field "%s".', $manager->getTable(), $field));
            }
            if (!is_scalar($value) || (string) $value === '') {
                return null;
            }
            $where[] = "`{$manager->getTable()}`.`$field` = " . StringLiteral::create($manager->getDB(), $value);
        }

        $record = $manager->findOneByParams(['where' => $where]);
        foreach ($record instanceof Record ? $criteria : [] as $field => $value) {
            $found = $record->getPropertyRaw($field);
            // MySQL also finds the number 5 for the text "5abc"
            if (is_numeric($found) && (string) $found !== (string) $value) {
                return null;
            }
        }

        return $record instanceof Record ? $record : null;
    }
}
