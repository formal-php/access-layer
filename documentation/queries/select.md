# `Select`

```php
use Formal\AccesLayer\{
    Query\Select,
    Table\Name,
};

$select = Select::from(Name::of('users'));
$users = $connection($select);
```

This will return all the content of the `users` table.

!!! note ""
    If you replace the constructor `::from()` by `::onDemand()` it will run your query lazily by returning a lazy `Sequence`, meaning it won't keep the results in memory allowing you to handle very large results.

## Specifying columns to return

```php
use Formal\AccesLayer\{
    Query\Select,
    Table\Name,
    Table\Column,
};

$select = Select::from(Name::of('users'))->columns(
    Column\Name::of('username'),
    Column\Name::of('name'),
);
$users = $connection($select);
```

## Filter rows

To filter the rows to select this library uses the [specification pattern](https://github.com/innmind/specification).

```php
use Formal\AccesLayer\{
    Query\Select,
    Table\Name,
    Table\Column,
};
use Innmind\Specification\{
    Comparator\Property,
    Sign,
};

final class Username
{
    public static function of(string $username): Property
    {
        return Property::of(
            'username', // this is the name of the column,
            Sign::equality,
            $username,
        );
    }
}

$select = Select::from(Name::of('users'))->where(
    Username::of('some username')->or(Username::of('other username')),
);
$users = $connection($select);
```

!!! note ""
    The property name can include the name of the table to match by using the format `'{table}.{column}'`.

    The value of the specification can also be a query (this will translated to a sub query).

## Select inline values

On top of specifying the columns to fetch from the table you can specify values as virtual columns. This is very useful when using a `Select` to [insert multiple values at once](insert.md#select-insert).

```php
use Formal\AccesLayer\{
    Query\Select,
    Table\Name,
    Table\Column,
    Row,
};

$select = Select::from(Name::of('users'))->columns(
    Column\Name::of('id'),
    Row\Value::of(
        Column\Name::of('score'),
        0,
    ),
);
```

This will return as many rows as you have users and with a `0` in the `score` column.

You could use this query to populate a new table `users_score`.

??? warning
    PostgreSQL is more strict than MySQL when specifying inline strings. It will fail when it deems strings to not be valid utf8 strings.

    Initially this feature was tested against any [unicode string](https://innmind.org/BlackBox/sets/#__tabbed_2_3) but PostgreSQL would regularly fail on some of them. It may only be some character blocks that cause problems. But for the time being it's now only tested on alphanumerical characters.

## Pagination

=== "By offset"
    ```php
    use Formal\AccessLayer\{
        Query\Select,
        Table\Name,
    };

    $select = Select::from(Name::of('users'))
        ->limit(1_000, 2_000);
    ```

    This translates to `#!sql SELECT * FROM users LIMIT 1000 OFFSET 2000`.

=== "By cursor"
    ```php
    use Formal\AccessLayer\{
        Query\Select,
        Query\Select\Cursor,
        Query\Select\Direction,
        Table\Name,
        Table\Column,
    };

    $cursor = Cursor::of(Column\Name::of('name'), Direction::asc)
        ->and(Column\Name::of('username'), Direction::desc);
    $select = Select::from(Name::of('users'))
        ->limit(1_000)
        ->via($cursor);
    $page1 = $connection($select);
    $page2 = $page1
        ->last()
        ->map($cursor->following(...))
        ->map($select->via(...))
        ->toSequence()
        ->flatMap($connection);
    ```

    This translates to:

    - page 1: `#!sql SELECT * FROM users ORDER BY name ASC, username DESC LIMIT 1000`
    - page 2: `#!sql SELECT * FROM users WHERE name > ? OR (name = ? AND username < ?) ORDER BY name ASC, username DESC LIMIT 1000`.

    ??? warning
        Make sure the columns used for the cursor act like a unique composite key, otherwise you might skip some rows between the pages.

        A good strategy is to include the primary key as the last column of the cursor.
