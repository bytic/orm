<?php

namespace Nip\Records\Tests\Relations;

use Mockery as m;
use Nip\Database\Connections\Connection;
use Nip\Records\Collections\Collection;
use Nip\Records\RecordManager;
use Nip\Records\Relations\HasAndBelongsToMany;
use Nip\Records\Tests\Fixtures\Records\Books\Book;
use Nip\Records\Tests\Fixtures\Records\Books\Books;
use Nip\Records\Tests\Fixtures\Records\Shelves\Shelf;
use Nip\Records\Tests\Fixtures\Records\Shelves\Shelves;

/**
 * Class HasAndBelongsToManyTest
 * @package Nip\Records\Tests\Relations
 */
class HasAndBelongsToManyTest extends \Nip\Records\Tests\AbstractTest
{
    public function testTableNameGeneration()
    {
        $tableA = new RecordManager();
        $tableA->setTable('tableA');

        $tableB = new RecordManager();
        $tableB->setTable('tableB');

        $relation = new HasAndBelongsToMany();
        $relation->setManager($tableA);
        $relation->setWith($tableB);
        self::assertEquals('tableA_tableB', $relation->getTable());

        $relation = new HasAndBelongsToMany();
        $relation->setManager($tableB);
        $relation->setWith($tableA);
        self::assertEquals('tableA_tableB', $relation->getTable());
    }

    public function testEmptyRecordLoadRelation()
    {
        $record = new Book();
        $record->setManager(Books::instance());

        $relation = new HasAndBelongsToMany();
        $relation->setWith(Shelves::instance());
        $relation->setItem($record);
        $results = $relation->getResults();
        self::assertInstanceOf(Collection::class, $results);
        self::assertCount(0, $results);
    }

    public function testHasResultsForUnloadedNullEmptyAndNonEmptyResults()
    {
        $relation = new HasAndBelongsToMany();

        self::assertFalse($relation->hasResults());
        self::assertFalse($relation->isPopulated());

        $relation->setResults(null);
        self::assertFalse($relation->hasResults());

        $relation->setResults(new Collection());
        self::assertFalse($relation->hasResults());

        $relation->setResults(new Collection([new Book()]));
        self::assertTrue($relation->hasResults());
    }

    public function testSaveWithNullResultsDoesNotInsertConnections()
    {
        $relation = m::mock(HasAndBelongsToMany::class)->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $relation->shouldReceive('deleteConnections')->once();
        $relation->shouldReceive('newInsertQuery')->never();
        $relation->setResults(null);

        self::assertSame($relation, $relation->save());
    }

    public function testLinkTableWithItsOwnNumber()
    {
        $relation = $this->newRelationWithLinkTable();

        $new = new Book(['id' => 3]);
        $otherItem = new Book(['id' => 4, '__id' => 50, '__id_shelf' => 99, '__position' => 2]);
        $sameItem = new Book(['id' => 5, '__id' => 60, '__id_shelf' => 7]);
        $rows = $relation->attachData([$new, $otherItem, $sameItem]);

        self::assertSame(['id' => null, 'id_shelf' => 7, 'id_book' => 3, 'position' => false], $rows[0]);
        self::assertSame(['id' => null, 'id_shelf' => 7, 'id_book' => 4, 'position' => 2], $rows[1]);
        self::assertSame(['id' => 60, 'id_shelf' => 7, 'id_book' => 5, 'position' => false], $rows[2]);
    }

    private function newRelationWithLinkTable()
    {
        $relation = new class () extends HasAndBelongsToMany {
            public function getDB()
            {
                $connection = m::mock(Connection::class);
                $connection->shouldReceive('getMetadata->describeTable')->andReturn(['fields' => [
                    'id' => ['auto_increment' => true],
                    'id_shelf' => ['auto_increment' => false],
                    'id_book' => ['auto_increment' => false],
                    'position' => [],
                ]]);

                return $connection;
            }

            public function attachData(array $records): array
            {
                $query = new class () {
                    public array $rows = [];

                    public function data($data)
                    {
                        $this->rows[] = $data;
                    }
                };
                $this->queryAttachRecords($query, $records);

                return array_map(
                    fn ($row) => array_replace(array_flip(['id', 'id_shelf', 'id_book', 'position']), $row),
                    $query->rows
                );
            }
        };
        $shelf = new Shelf(['id' => 7]);
        $shelf->setManager(Shelves::instance());
        $relation->setManager(Shelves::instance());
        $relation->setWith(Books::instance());
        $relation->setItem($shelf);

        return $relation;
    }
}
