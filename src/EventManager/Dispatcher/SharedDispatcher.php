<?php

declare(strict_types=1);

namespace Nip\Records\EventManager\Dispatcher;

use Nip\Container\Container;
use Nip\Records\EventManager\Events\Event;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Sends the events of the records to the event dispatcher of the application.
 *
 * A listener can ask for one kind of event (RecordCreated::class), for all of them (Event::class) or for those of one
 * manager (the name of the event, such as "orm.created: App\Models\Posts\Posts").
 *
 * @internal
 */
class SharedDispatcher
{
    public static function dispatch(object $event): void
    {
        $dispatcher = $event instanceof Event ? self::dispatcher() : null;
        if ($dispatcher === null) {
            return;
        }

        foreach (array_unique([get_class($event), Event::class, $event->getName()]) as $name) {
            if ($dispatcher->hasListeners($name)) {
                $dispatcher->dispatch($event, $name);
            }
        }
    }

    private static function dispatcher(): ?EventDispatcherInterface
    {
        // Asked for each time, because the application can replace its container
        $container = class_exists(Container::class) ? Container::getInstance() : null;
        if ($container === null || !$container->has('events')) {
            return null;
        }
        $dispatcher = $container->get('events');

        return $dispatcher instanceof EventDispatcherInterface ? $dispatcher : null;
    }
}
