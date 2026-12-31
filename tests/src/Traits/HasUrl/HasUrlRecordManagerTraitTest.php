<?php

declare(strict_types=1);

namespace Nip\Records\Tests\Traits\HasUrl;

use Nip\Container\Container;
use Nip\Records\Tests\AbstractTest;
use Nip\Records\Tests\Fixtures\Records\Books\Books;

/**
 * Class HasUrlRecordManagerTraitTest
 * @package Nip\Records\Tests\Traits\HasUrl
 */
class HasUrlRecordManagerTraitTest extends AbstractTest
{
    /**
     * @dataProvider dataRoutes
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dataRoutes')]
    public function testRouteName(array $routes, string $action, string $expected)
    {
        $router = new class ($routes) {
            public function __construct(private array $routes)
            {
            }

            public function hasRoute($name): bool
            {
                return in_array($name, $this->routes, true);
            }

            public function assembleFull($name, $params): string
            {
                return $name . '?' . http_build_query($params);
            }
        };
        Container::getInstance()->set('router', $router);

        $books = new Books();
        $books->setController('books');

        self::assertSame($expected, $books->compileURL($action, ['page' => 2], 'admin'));
    }

    public static function dataRoutes(): array
    {
        return [
            'dot at the end, as before' => [['admin.books.', 'admin.books'], 'index', 'admin.books.?page=2'],
            'index' => [['admin.books.index', 'admin.books'], 'index', 'admin.books.index?page=2'],
            'controller only' => [['admin.books'], '', 'admin.books?page=2'],
            'other action' => [['admin.books', 'admin.books.add'], 'add', 'admin.books.add?page=2'],
            'no route' => [['admin.books'], 'add', 'admin.default?page=2&action=add&controller=books&module=admin'],
        ];
    }
}
