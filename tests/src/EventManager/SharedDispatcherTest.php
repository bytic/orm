<?php

declare(strict_types=1);

namespace Nip\Records\Tests\EventManager;

use Nip\Container\Container;
use Nip\Records\EventManager\EventManager;
use Nip\Records\EventManager\Events\Event;
use Nip\Records\EventManager\Events\Observe;
use Nip\Records\EventManager\Events\RecordCreated;
use Nip\Records\EventManager\Events\RecordDeleted;
use Nip\Records\EventManager\Events\RecordUpdating;
use Nip\Records\Tests\AbstractTest;
use Nip\Records\Tests\Fixtures\Records\Books\Books;
use Symfony\Component\EventDispatcher\EventDispatcher;

class SharedDispatcherTest extends AbstractTest
{
    private ?Container $previous = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previous = Container::getInstance();
        Container::setInstance(new Container());
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previous);
        parent::tearDown();
    }

    public function test_application_listeners_get_the_events()
    {
        $calls = [];
        $dispatcher = new EventDispatcher();
        $name = 'orm.created: ' . Books::class;
        foreach ([RecordCreated::class, Event::class, $name, RecordDeleted::class] as $key) {
            $dispatcher->addListener($key, function (Event $event) use (&$calls, $key) {
                $calls[] = $key;
            });
        }
        Container::getInstance()->set('events', $dispatcher);

        $event = Event::create(Observe::CREATED, Books::instance());

        self::assertSame($event, EventManager::instance()->dispatch($event));
        self::assertSame([RecordCreated::class, Event::class, $name], $calls);
    }

    public function test_listeners_of_the_manager_are_called_first()
    {
        $calls = [];
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(RecordUpdating::class, function () use (&$calls) {
            $calls[] = 'application';
        });
        Container::getInstance()->set('events', $dispatcher);
        $manager = Books::instance();
        EventManager::instance()->registerModelEvent(Observe::UPDATING, $manager, function () use (&$calls) {
            $calls[] = 'manager';
        });

        EventManager::instance()->dispatch(Event::create(Observe::UPDATING, $manager));

        self::assertSame(['manager', 'application'], $calls);
    }

    public function test_works_without_a_shared_dispatcher()
    {
        $event = Event::create('custom', Books::instance());

        self::assertSame(Event::class, get_class($event));
        self::assertSame($event, EventManager::instance()->dispatch($event));
    }
}
