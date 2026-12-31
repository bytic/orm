<?php

declare(strict_types=1);

namespace Nip\Records\Tests\Symfony\Validator;

use Mockery;
use Nip\Records\Locator\ModelLocator;
use Nip\Records\Symfony\Validator\UniqueRecord;
use Nip\Records\Tests\AbstractTest;
use Nip\Records\Tests\Fixtures\Records\Books\Book;
use Nip\Records\Tests\Fixtures\Records\Books\Books;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Exception\ConstraintDefinitionException;
use Symfony\Component\Validator\Validation;

class UniqueRecordValidatorTest extends AbstractTest
{
    private array $where = [];

    private int $count = 0;

    private $previous;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previous = Books::instance();
        $manager = Mockery::mock(Books::class)->makePartial();
        $manager->shouldReceive('countByParams')->andReturnUsing(function (array $params) {
            $this->where[] = $params['where'];

            return $this->count;
        });
        $manager->shouldReceive('isNullable')->andReturnUsing(fn ($field) => $field === 'id_event');
        ModelLocator::set(Books::class, $manager);
    }

    protected function tearDown(): void
    {
        ModelLocator::set(Books::class, $this->previous);
        parent::tearDown();
    }

    public function test_value()
    {
        $constraint = new UniqueRecord(manager: Books::class, fields: 'hash');
        self::assertCount(0, $this->validate('abc', $constraint));
        self::assertSame([["`books`.`hash` IN ('abc')"]], $this->where);

        $this->count = 1;
        $violations = $this->validate('abc', $constraint);
        self::assertCount(1, $violations);
        self::assertSame('This value is already used.', $violations[0]->getMessage());
        self::assertSame(UniqueRecord::NOT_UNIQUE_ERROR, $violations[0]->getCode());
    }

    public function test_the_changed_record_is_left_out()
    {
        $constraint = new UniqueRecord(manager: Books::class, fields: 'hash', except: $this->book(['id' => 5]));
        $this->validate('abc', $constraint);

        self::assertSame([["`books`.`hash` IN ('abc')", "NOT (`books`.`id` = '5')"]], $this->where);
    }

    public function test_escaped_text_of_bytic_forms_is_found()
    {
        $this->validate("O'Brien", new UniqueRecord(manager: Books::class, fields: 'hash'));

        self::assertSame([["`books`.`hash` IN ('O'Brien', 'O&#039;Brien')"]], $this->where);
    }

    public function test_empty_value_of_a_nullable_field()
    {
        $this->count = 1;

        self::assertCount(0, $this->validate('', new UniqueRecord(manager: Books::class, fields: 'id_event')));
        self::assertCount(1, $this->validate('', new UniqueRecord(manager: Books::class, fields: 'hash')));
        self::assertCount(0, $this->validate(null, new UniqueRecord(manager: Books::class, fields: 'hash')));
    }

    public function test_record_with_the_unique_indexes_of_its_table()
    {
        $this->count = 1;
        $book = $this->book(['id' => 5, 'id_event' => 1, 'id_volunteer' => 2, 'hash' => 'abc']);
        $violations = $this->validate($book, new UniqueRecord());

        self::assertSame(
            [
                ["`books`.`id_event` IN ('1')", "`books`.`id_volunteer` IN ('2')", "NOT (`books`.`id` = '5')"],
                ["`books`.`hash` IN ('abc')", "NOT (`books`.`id` = '5')"],
            ],
            $this->where
        );
        self::assertSame(
            ['id_event', 'hash'],
            [$violations[0]->getPropertyPath(), $violations[1]->getPropertyPath()]
        );
    }

    public function test_symfony_form_field_leaves_out_the_record_of_the_form()
    {
        $this->count = 1;
        $form = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->getFormFactory()
            ->createBuilder(data: $this->book(['id' => 5, 'hash' => 'old']), options: ['data_class' => Book::class])
            ->add('hash', TextType::class, [
                'constraints' => [new UniqueRecord(manager: Books::class, fields: 'hash')],
            ])
            ->getForm()
            ->submit(['hash' => 'new']);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('hash')->getErrors());
        self::assertSame([["`books`.`hash` IN ('new')", "NOT (`books`.`id` = '5')"]], $this->where);
    }

    public function test_unknown_field()
    {
        $this->expectException(ConstraintDefinitionException::class);
        $this->validate('abc', new UniqueRecord(manager: Books::class, fields: 'nothing'));
    }

    public function test_value_needs_a_manager()
    {
        $this->expectException(ConstraintDefinitionException::class);
        $this->validate('abc', new UniqueRecord(fields: 'hash'));
    }

    private function book(array $data): Book
    {
        $book = new Book();
        $book->setManager(ModelLocator::get(Books::class));
        $book->setManagerName(Books::class);
        $book->writeData($data);

        return $book;
    }

    private function validate(mixed $value, UniqueRecord $constraint): ConstraintViolationListInterface
    {
        return Validation::createValidator()->validate($value, $constraint);
    }
}
