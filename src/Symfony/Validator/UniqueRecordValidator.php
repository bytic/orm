<?php

declare(strict_types=1);

namespace Nip\Records\Symfony\Validator;

use Nip\Records\AbstractModels\Record;
use Nip\Records\AbstractModels\RecordManager;
use Nip\Records\Locator\ModelLocator;
use Nip\Records\Query\StringLiteral;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\ConstraintDefinitionException;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class UniqueRecordValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof UniqueRecord) {
            throw new UnexpectedTypeException($constraint, UniqueRecord::class);
        }
        if ($value === null) {
            return;
        }

        if ($value instanceof Record) {
            $this->validateRecord($value, $constraint);

            return;
        }

        if ($constraint->manager === null || count($constraint->fields) !== 1) {
            throw new ConstraintDefinitionException(
                'UniqueRecord needs a "manager" and one field when it checks a value that is not a record.'
            );
        }
        $manager = ModelLocator::get($constraint->manager);
        $except = $constraint->except ?? $this->recordOfForm($manager);
        if ($this->isUsed($manager, [$constraint->fields[0] => $value], $except)) {
            $this->addViolation($constraint, $value);
        }
    }

    private function validateRecord(Record $record, UniqueRecord $constraint): void
    {
        $manager = $constraint->manager === null ? $record->getManager() : ModelLocator::get($constraint->manager);
        $groups = $constraint->fields ? [$constraint->fields] : $manager->getUniqueFields();

        foreach ($groups as $fields) {
            $values = [];
            foreach ($fields as $field) {
                $values[$field] = $record->getPropertyRaw($field);
            }
            if ($this->isUsed($manager, $values, $constraint->except ?? $record)) {
                $path = $constraint->errorPath ?? reset($fields);
                $this->addViolation($constraint, $values[$path] ?? reset($values), $path);
            }
        }
    }

    private function isUsed(RecordManager $manager, array $values, ?Record $except): bool
    {
        $table = $manager->getTable();
        $where = [];
        foreach ($values as $field => $value) {
            if (!$manager->hasField($field)) {
                throw new ConstraintDefinitionException(
                    sprintf('The table "%s" has no field "%s" for UniqueRecord.', $table, $field)
                );
            }
            $value = $this->toDatabase($value);
            if ($value === '' && $manager->isNullable($field)) {
                // Saved as NULL, which can be there more than once
                return false;
            }
            // Bytic forms save escaped text and Symfony forms save it as it was typed
            $spellings = array_unique([
                $value,
                htmlentities($value, ENT_QUOTES, 'UTF-8'),
                html_entity_decode($value, ENT_QUOTES, 'UTF-8'),
            ]);
            $literals = [];
            foreach ($spellings as $spelling) {
                $literals[] = StringLiteral::create($manager->getDB(), $spelling);
            }
            $where[] = "`$table`.`$field` IN (" . implode(', ', $literals) . ')';
        }

        if ($except !== null && $except->hasPrimaryKey()) {
            $same = [];
            foreach ((array) $manager->getPrimaryKey() as $field) {
                $same[] = "`$table`.`$field` = " . StringLiteral::create($manager->getDB(), $except->{$field});
            }
            $where[] = 'NOT (' . implode(' AND ', $same) . ')';
        }

        return $manager->countByParams(['where' => $where]) > 0;
    }

    /**
     * Empty values are saved as '' by the record manager.
     */
    private function toDatabase(mixed $value): string
    {
        if ($value instanceof \BackedEnum) {
            $value = $value->value;
        }
        if ($value instanceof \DateTimeInterface) {
            $value = $value->format('Y-m-d H:i:s');
        }

        return empty($value) ? '' : (string) $value;
    }

    /**
     * The record that a Symfony form changes, so that it can keep its own value.
     */
    private function recordOfForm(RecordManager $manager): ?Record
    {
        $form = $this->context->getObject();
        while ($form instanceof FormInterface) {
            $data = $form->getData();
            if ($data instanceof Record && $data->getManager() === $manager) {
                return $data;
            }
            $form = $form->getParent();
        }

        return null;
    }

    private function addViolation(UniqueRecord $constraint, mixed $value, ?string $path = null): void
    {
        $violation = $this->context->buildViolation($constraint->message)
            ->setParameter('{{ value }}', $this->formatValue($value))
            ->setInvalidValue($value)
            ->setCode(UniqueRecord::NOT_UNIQUE_ERROR);
        if ($path !== null) {
            $violation->atPath($path);
        }
        $violation->addViolation();
    }
}
