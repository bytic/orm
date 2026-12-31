<?php

declare(strict_types=1);

namespace Nip\Records\Tests\Symfony\HttpKernel;

use LogicException;
use Mockery;
use Nip\Records\Locator\ModelLocator;
use Nip\Records\Record;
use Nip\Records\Symfony\HttpKernel\MapRecord;
use Nip\Records\Symfony\HttpKernel\RecordValueResolver;
use Nip\Records\Tests\AbstractTest;
use Nip\Records\Tests\Fixtures\Records\Books\Book;
use Nip\Records\Tests\Fixtures\Records\Books\Books;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadataFactory;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RecordValueResolverTest extends AbstractTest
{
    private array $where = [];

    private ?Book $found = null;

    private $previous;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previous = Books::instance();
        $manager = Mockery::mock(Books::class)->makePartial();
        $manager->shouldReceive('findOneByParams')->andReturnUsing(function (array $params) {
            $this->where[] = $params['where'];

            return $this->found;
        });
        ModelLocator::set(Books::class, $manager);
        $this->found = new Book(['id' => 5, 'hash' => 'abc']);
    }

    protected function tearDown(): void
    {
        ModelLocator::set(Books::class, $this->previous);
        parent::tearDown();
    }

    public function test_primary_key()
    {
        $controller = function (Book $book) {
        };

        self::assertSame([$this->found], $this->resolve($controller, ['id' => '5']));
        self::assertSame([$this->found], $this->resolve($controller, ['book' => '5', 'id' => '9']));
        self::assertSame([["`books`.`id` = '5'"], ["`books`.`id` = '5'"]], $this->where);
    }

    public function test_other_id_parameter()
    {
        $controller = function (#[MapRecord(id: 'book_id')] Book $book) {
        };

        self::assertSame([$this->found], $this->resolve($controller, ['book_id' => '5', 'id' => '9']));
        self::assertSame([], $this->resolve($controller, ['id' => '9']));
        self::assertSame([["`books`.`id` = '5'"]], $this->where);
    }

    public function test_mapping()
    {
        $controller = function (#[MapRecord(mapping: ['slug' => 'hash'])] Book $book) {
        };

        self::assertSame([$this->found], $this->resolve($controller, ['slug' => 'abc']));
        self::assertSame([], $this->resolve($controller, []));
        self::assertSame([["`books`.`hash` = 'abc'"]], $this->where);
    }

    public function test_route_mapping()
    {
        $controller = function (Book $book) {
        };
        $mapping = ['hash' => ['book', 'hash']];

        // Put together by Symfony's router, and as ByTIC's router gives it
        self::assertSame([$this->found], $this->resolve($controller, ['book' => ['hash' => 'abc']]));
        self::assertSame(
            [$this->found],
            $this->resolve($controller, ['hash' => 'abc', '_route_mapping' => $mapping])
        );
        self::assertSame([["`books`.`hash` = 'abc'"], ["`books`.`hash` = 'abc'"]], $this->where);
    }

    public function test_text_that_only_starts_with_the_number()
    {
        $this->expectException(NotFoundHttpException::class);
        $this->resolve(function (Book $book) {
        }, ['id' => '5abc']);
    }

    public function test_missing_record()
    {
        $this->found = null;
        self::assertSame([null], $this->resolve(function (?Book $book) {
        }, ['id' => '7']));

        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('No such book');
        $this->resolve(function (#[MapRecord(message: 'No such book')] Book $book) {
        }, ['id' => '7']);
    }

    public function test_unknown_field()
    {
        $this->expectException(LogicException::class);
        $this->resolve(function (#[MapRecord(mapping: ['slug' => 'nothing'])] Book $book) {
        }, ['slug' => 'abc']);
    }

    public function test_other_arguments_are_left_alone()
    {
        self::assertSame([], $this->resolve(function (string $id) {
        }, ['id' => '5']));
        self::assertSame([], $this->resolve(function (Request $id) {
        }, ['id' => '5']));
        self::assertSame([], $this->resolve(function (Record $id) {
        }, ['id' => '5']));
        self::assertSame([], $this->resolve(function (Book $book) {
        }, ['book' => new Book(), 'id' => '5']));
        self::assertSame([], $this->resolve(function (Book $book) {
        }, []));
        self::assertSame([], $this->where);
    }

    private function resolve(\Closure $controller, array $attributes): array
    {
        $argument = (new ArgumentMetadataFactory())->createArgumentMetadata($controller)[0];
        self::assertInstanceOf(ArgumentMetadata::class, $argument);
        $request = new Request();
        $request->attributes->add($attributes);

        return [...(new RecordValueResolver())->resolve($request, $argument)];
    }
}
