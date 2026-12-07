<?php
declare(strict_types = 1);

namespace Properties\Formal\AccessLayer\Connection;

use Formal\AccessLayer\{
    Query\MultipleInsert,
    Query\Select,
    Query\Select\Cursor,
    Query\Select\Direction,
    Table\Name,
    Table\Column,
    Row,
    Connection,
};
use Fixtures\Formal\AccessLayer\Table;
use Innmind\Specification\{
    Comparator,
    Sign,
};
use Innmind\Immutable\Sequence;
use Innmind\BlackBox\{
    Property,
    Set,
    Runner\Assert,
};

/**
 * @implements Property<Connection>
 */
final class SelectCursor implements Property
{
    private Name|Name\Aliased $table;
    private string $uuid1;
    private string $uuid2;
    private string $uuid3;
    private string $uuid4;
    private string $username;
    private int $number;

    public function __construct(
        Name|Name\Aliased $table,
        string $uuid1,
        string $uuid2,
        string $uuid3,
        string $uuid4,
        string $username,
        int $number,
    ) {
        $this->table = $table;
        $this->uuid1 = $uuid1;
        $this->uuid2 = $uuid2;
        $this->uuid3 = $uuid3;
        $this->uuid4 = $uuid4;
        $this->username = $username;
        $this->number = $number;
    }

    public static function any(): Set
    {
        return Set::compose(
            static fn(...$args) => new self(...$args),
            Set::either(
                Set::of(Name::of('test')),
                Table\Name::any()->map(static fn($alias) => Name::of('test')->as(
                    $alias->toString(),
                )),
            ),
            Set::uuid(),
            Set::uuid(),
            Set::uuid(),
            Set::uuid(),
            Set::strings()
                ->madeOf(Set::strings()->chars()->ascii())
                ->between(0, 254),
            Set::integers(),
        );
    }

    public function applicableTo(object $connection): bool
    {
        return true;
    }

    public function ensureHeldBy(Assert $assert, object $connection): object
    {
        $insert = MultipleInsert::into(
            Name::of('test'),
            Column\Name::of('id'),
            Column\Name::of('username'),
            Column\Name::of('registerNumber'),
        );
        $_ = $connection($insert(Sequence::of(
            Row::of([
                'id' => $this->uuid1,
                'username' => 'a'.$this->username,
                'registerNumber' => $this->number,
            ]),
            Row::of([
                'id' => $this->uuid2,
                'username' => 'a'.$this->username,
                'registerNumber' => $this->number + 1,
            ]),
            Row::of([
                'id' => $this->uuid3,
                'username' => 'b'.$this->username,
                'registerNumber' => $this->number,
            ]),
            Row::of([
                'id' => $this->uuid4,
                'username' => 'b'.$this->username,
                'registerNumber' => $this->number + 1,
            ]),
        )));

        $table = $this->table;
        $select = Select::from($table)
            ->where(Comparator\Property::of(
                'id',
                Sign::in,
                [$this->uuid1, $this->uuid2, $this->uuid3, $this->uuid4],
            ))
            ->limit(1);

        $pages = Sequence::lazy(static function() use ($connection, $table, $select) {
            $cursor = Cursor::of(
                Column\Name::of('username')->in($table),
                Direction::asc,
            )->and(
                Column\Name::of('registerNumber')->in($table),
                Direction::asc,
            );
            $select = $select->via($cursor);
            $page = $connection($select);

            while (!$page->empty()) {
                yield $page;

                $page = $page
                    ->last()
                    ->map($cursor->following(...))
                    ->map($select->via(...))
                    ->toSequence()
                    ->flatMap($connection);
            }
        });
        $assert->same(4, $pages->size());
        $assert->same(
            [$this->uuid1, $this->uuid2, $this->uuid3, $this->uuid4],
            $pages
                ->flatMap(static fn($page) => $page)
                ->flatMap(static fn($row) => $row->column('id')->toSequence())
                ->toList(),
        );

        $pages = Sequence::lazy(static function() use ($connection, $table, $select) {
            $cursor = Cursor::of(
                Column\Name::of('username')->in($table),
                Direction::asc,
            )->and(
                Column\Name::of('registerNumber')->in($table),
                Direction::desc,
            );
            $select = $select->via($cursor);
            $page = $connection($select);

            while (!$page->empty()) {
                yield $page;

                $page = $page
                    ->last()
                    ->map($cursor->following(...))
                    ->map($select->via(...))
                    ->toSequence()
                    ->flatMap($connection);
            }
        });
        $assert->same(
            [$this->uuid2, $this->uuid1, $this->uuid4, $this->uuid3],
            $pages
                ->flatMap(static fn($page) => $page)
                ->flatMap(static fn($row) => $row->column('id')->toSequence())
                ->toList(),
        );

        $pages = Sequence::lazy(static function() use ($connection, $table, $select) {
            $cursor = Cursor::of(
                Column\Name::of('username')->in($table),
                Direction::desc,
            )->and(
                Column\Name::of('registerNumber')->in($table),
                Direction::asc,
            );
            $select = $select->via($cursor);
            $page = $connection($select);

            while (!$page->empty()) {
                yield $page;

                $page = $page
                    ->last()
                    ->map($cursor->following(...))
                    ->map($select->via(...))
                    ->toSequence()
                    ->flatMap($connection);
            }
        });
        $assert->same(
            [$this->uuid3, $this->uuid4, $this->uuid1, $this->uuid2],
            $pages
                ->flatMap(static fn($page) => $page)
                ->flatMap(static fn($row) => $row->column('id')->toSequence())
                ->toList(),
        );

        $pages = Sequence::lazy(static function() use ($connection, $table, $select) {
            $cursor = Cursor::of(
                Column\Name::of('username')->in($table),
                Direction::desc,
            )->and(
                Column\Name::of('registerNumber')->in($table),
                Direction::desc,
            );
            $select = $select->via($cursor);
            $page = $connection($select);

            while (!$page->empty()) {
                yield $page;

                $page = $page
                    ->last()
                    ->map($cursor->following(...))
                    ->map($select->via(...))
                    ->toSequence()
                    ->flatMap($connection);
            }
        });
        $assert->same(
            [$this->uuid4, $this->uuid3, $this->uuid2, $this->uuid1],
            $pages
                ->flatMap(static fn($page) => $page)
                ->flatMap(static fn($row) => $row->column('id')->toSequence())
                ->toList(),
        );

        $pages = Sequence::lazy(static function() use ($connection, $table, $select) {
            $cursor = Cursor::of(
                Column\Name::of('username'),
                Direction::desc,
            )->and(
                Column\Name::of('registerNumber'),
                Direction::desc,
            );
            $select = $select->via($cursor);
            $page = $connection($select);

            while (!$page->empty()) {
                yield $page;

                $page = $page
                    ->last()
                    ->map($cursor->following(...))
                    ->map($select->via(...))
                    ->toSequence()
                    ->flatMap($connection);
            }
        });
        $assert->same(
            [$this->uuid4, $this->uuid3, $this->uuid2, $this->uuid1],
            $pages
                ->flatMap(static fn($page) => $page)
                ->flatMap(static fn($row) => $row->column('id')->toSequence())
                ->toList(),
        );

        return $connection;
    }
}
