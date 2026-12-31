# ORM
ByTIC ORM component

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bytic/orm.svg?style=flat-square)](https://packagist.org/packages/bytic/orm)
[![Latest Stable Version](https://poser.pugx.org/bytic/orm/v/stable)](https://packagist.org/packages/bytic/orm)
[![Latest Unstable Version](https://poser.pugx.org/bytic/orm/v/unstable)](https://packagist.org/packages/bytic/orm)

[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![Build Status](https://img.shields.io/travis/bytic/orm/master.svg?style=flat-square)](https://travis-ci.org/bytic/framework)
[![SensioLabsInsight](https://insight.sensiolabs.com/projects/fac4cb9c-22b4-47e9-aabc-4344588434a4/mini.png)](https://insight.sensiolabs.com/projects/fac4cb9c-22b4-47e9-aabc-4344588434a4)
[![Quality Score](https://img.shields.io/scrutinizer/g/bytic/orm.svg?style=flat-square)](https://scrutinizer-ci.com/g/bytic/orm)
[![StyleCI](https://styleci.io/repos/119893593/shield?branch=master)](https://styleci.io/repos/119893593)
[![Total Downloads](https://img.shields.io/packagist/dt/bytic/orm.svg?style=flat-square)](https://packagist.org/packages/bytic/orm)

## Symfony

These parts are optional. In an application with Symfony bundles, bytic/application 2.3 connects them.

### Unique values

`UniqueRecord` works like Doctrine's `UniqueEntity` and needs `symfony/validator`.

```php
use Nip\Records\Symfony\Validator\UniqueRecord;

// On a record. Without "fields" it checks every unique index of the table.
#[UniqueRecord(fields: ['email'])]
class User extends \Nip\Records\Record
{
}

// On one field, in Symfony forms and in the "constraints" option of ByTIC forms
new UniqueRecord(manager: Users::class, fields: 'email', except: $user);
```

`except` is the record that is being changed. A field of a Symfony form finds it by itself when the data of the form is
that record. The check does not replace a unique index in the database: two requests at the same time can both pass it.

### Records as controller arguments

`RecordValueResolver` loads a record from the route, and gives a 404 page when there is none.

```php
#[Route('/posts/{id}')]
public function show(Post $post)

#[Route('/posts/{slug:post}')]
public function show(Post $post)

#[Route('/posts/{postSlug}/comments/{commentId}')]
public function comment(
    #[MapRecord(mapping: ['postSlug' => 'slug'])] Post $post,
    #[MapRecord(id: 'commentId')] ?Comment $comment
)
```

It does not check permissions: use `#[IsGranted('edit', subject: 'post')]` for that.

### Events

The events of the records also go to the event dispatcher of the application (`events`), after the listeners of the
manager: `RecordCreating`, `RecordCreated`, `RecordUpdating`, `RecordUpdated`, `RecordDeleting` and `RecordDeleted`.

```php
use Nip\Records\EventManager\Events\RecordCreated;

#[AsEventListener]
public function onCreated(RecordCreated $event): void
{
    if ($event->getRecord() instanceof Comment) {
        // ...
    }
}
```

Listen to `Event::class` for all of them, or to a name such as `orm.created: App\Models\Posts\Posts` for one manager.
Queries that write directly, such as `deleteByParams()`, have no events.

#### Inspiration
* https://github.com/cycle/orm
* https://github.com/illuminate/database/tree/master/Eloquent
* https://github.com/doctrine
* https://github.com/Tharos/LeanMapper
* https://github.com/spiral/orm