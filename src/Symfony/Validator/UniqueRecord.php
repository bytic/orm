<?php

declare(strict_types=1);

namespace Nip\Records\Symfony\Validator;

use Nip\Records\AbstractModels\Record;
use Symfony\Component\Validator\Attribute\HasNamedArguments;
use Symfony\Component\Validator\Constraint;

/**
 * Checks that no other record has the same values, as UniqueEntity does for Doctrine.
 *
 * On a record: #[UniqueRecord(fields: ['email'])], or #[UniqueRecord] for all unique indexes of its table.
 * On a form field: new UniqueRecord(manager: Users::class, fields: 'email', except: $user).
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
class UniqueRecord extends Constraint
{
    public const NOT_UNIQUE_ERROR = '5d0c6b0e-6f43-4d0e-9d0b-0a7a3f7f8b11';

    protected const ERROR_NAMES = [
        self::NOT_UNIQUE_ERROR => 'NOT_UNIQUE_ERROR',
    ];

    /** @var string[] */
    public array $fields;

    /**
     * @param string|string[] $fields    the fields that are unique together; a form field checks one
     * @param string|null     $manager   the class of the record manager, needed on a form field
     * @param Record|null     $except    the record that is being changed, for a form field
     * @param string|null     $errorPath the field that shows the error, the first one by default
     */
    #[HasNamedArguments]
    public function __construct(
        string|array $fields = [],
        public ?string $manager = null,
        public ?Record $except = null,
        public ?string $errorPath = null,
        public string $message = 'This value is already used.',
        ?array $groups = null,
        mixed $payload = null
    ) {
        parent::__construct(null, $groups, $payload);

        $this->fields = array_values((array) $fields);
    }

    public function getTargets(): string|array
    {
        return [self::CLASS_CONSTRAINT, self::PROPERTY_CONSTRAINT];
    }
}
