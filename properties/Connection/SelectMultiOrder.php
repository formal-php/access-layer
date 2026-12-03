<?php
declare(strict_types = 1);

namespace Properties\Formal\AccessLayer\Connection;

use Formal\AccessLayer\{
    Query\MultipleInsert,
    Query\Select,
    Query\Select\Direction,
    Table\Name,
    Table\Column,
    Row,
    Connection,
};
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
final class SelectMultiOrder implements Property
{
    private string $uuid1;
    private string $uuid2;
    private string $uuid3;
    private string $username;
    private int $number;

    public function __construct(
        string $uuid1,
        string $uuid2,
        string $uuid3,
        string $username,
        int $number,
    ) {
        $this->uuid1 = $uuid1;
        $this->uuid2 = $uuid2;
        $this->uuid3 = $uuid3;
        $this->username = $username;
        $this->number = $number;
    }

    public static function any(): Set
    {
        return Set::compose(
            static fn(...$args) => new self(...$args),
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
                'username' => 'b'.$this->username,
                'registerNumber' => $this->number,
            ]),
            Row::of([
                'id' => $this->uuid3,
                'username' => 'b'.$this->username,
                'registerNumber' => $this->number + 1,
            ]),
        )));

        $table = Name::of('test');
        $select = Select::from($table)
            ->orderBy(
                Column\Name::of('username')->in($table),
                Direction::asc,
            )
            ->andOrderBy(
                Column\Name::of('registerNumber')->in($table),
                Direction::desc,
            )
            ->where(Comparator\Property::of(
                'id',
                Sign::in,
                [$this->uuid1, $this->uuid2, $this->uuid3],
            ));
        $rows = $connection($select);

        $assert
            ->expected([$this->uuid1, $this->uuid3, $this->uuid2])
            ->same(
                $rows
                    ->flatMap(static fn($row) => $row->column('id')->toSequence())
                    ->toList(),
            );

        $rows = $connection(
            $select
                ->orderBy(
                    Column\Name::of('username')->in($table),
                    Direction::desc,
                )
                ->andOrderBy(
                    Column\Name::of('registerNumber')->in($table),
                    Direction::asc,
                ),
        );

        $assert
            ->expected([$this->uuid2, $this->uuid3, $this->uuid1])
            ->same(
                $rows
                    ->flatMap(static fn($row) => $row->column('id')->toSequence())
                    ->toList(),
            );

        return $connection;
    }
}
