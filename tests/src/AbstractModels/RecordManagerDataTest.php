<?php

declare(strict_types=1);

namespace Nip\Records\Tests\AbstractModels;

use Nip\Records\Tests\AbstractTest;
use Nip\Records\Tests\Fixtures\Records\Books\Book;
use Nip\Records\Tests\Fixtures\Records\Books\Books;

/**
 * Loading, changing and inserting the data of records.
 */
class RecordManagerDataTest extends AbstractTest
{
    public function testLoadingAgainKeepsUnsavedChanges()
    {
        $books = $this->books();
        $book = $books->getNew(['id' => 5, 'hash' => 'old', 'first_name' => 'Ann']);
        $books->getRegistry()->set(5, $book);
        $book->hash = 'changed';

        $again = $books->getNew(['id' => 5, 'hash' => 'old', 'first_name' => 'Maria']);

        self::assertSame($book, $again);
        self::assertSame('changed', $book->hash);
        self::assertSame('Maria', $book->first_name);
        self::assertSame(['hash' => 'changed'], $book->getDirty());
    }

    public function testLoadingAgainKeepsValuesThatWereNotLoaded()
    {
        $books = $this->books();
        $book = $books->getNew(['id' => 5]);
        $books->getRegistry()->set(5, $book);
        $book->hash = 'changed';

        $books->getNew(['id' => 5, 'hash' => 'old', 'first_name' => 'Maria']);

        self::assertSame('changed', $book->hash);
        self::assertSame('Maria', $book->first_name);
    }

    public function testLoadingAgainRefreshesValuesThatOnlyACastChanged()
    {
        $books = $this->books();
        $books->setModel(get_class(new class () extends Book {
            protected $casts = ['hash' => 'datetime'];
        }));
        $book = $books->getNew(['id' => 5, 'hash' => '2020-01-01']);
        $books->getRegistry()->set(5, $book);

        $books->getNew(['id' => 5, 'hash' => '2021-01-01']);

        self::assertSame('2021-01-01', $book->hash->format('Y-m-d'));
    }

    public function testInsertWritesTheDataOfGetNew()
    {
        $books = $this->books();
        $book = $books->getNew(['hash' => 'abc', 'first_name' => 'Ann']);

        $sql = $books->insertQuery($book, false)->assemble();

        self::assertStringContainsString("'abc'", $sql);
        self::assertStringContainsString("'Ann'", $sql);
        self::assertSame('abc', $book->getOriginal('hash'));
    }

    public function testInsertOfALoadedRecordGetsANewNumber()
    {
        $books = $this->books();
        $book = $books->getNew(['id' => 5, 'hash' => 'abc']);
        self::assertStringNotContainsString('`id`', $books->insertQuery($book, false)->assemble());

        $book->id = 6;
        self::assertStringContainsString('`id`', $books->insertQuery($book, false)->assemble());
    }

    public function testHasField()
    {
        self::assertTrue($this->books()->hasField('hash'));
        self::assertFalse($this->books()->hasField('missing'));
    }

    private function books(): Books
    {
        $books = new Books();
        $books->setPrimaryKey('id');

        return $books;
    }
}
