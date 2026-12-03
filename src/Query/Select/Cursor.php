<?php
declare(strict_types = 1);

namespace Formal\AccessLayer\Query\Select;

use Formal\AccessLayer\{
    Query\Select,
    Row,
    Table,
    Table\Column,
};
use Innmind\Specification\{
    Specification,
    Sign,
    Comparator\Property,
};
use Innmind\Immutable\Sequence;

/**
 * @psalm-immutable
 */
final class Cursor
{
    /**
     * @param Sequence<array{Column\Name|Column\Name\Namespaced, Direction}> $columns
     */
    private function __construct(
        private Sequence $columns,
        private ?Row $following,
    ) {
    }

    public function __invoke(Select $select): Select
    {
        $select = $this->columns->match(
            static fn($first, $rest) => $rest->reduce(
                $select->orderBy($first[0], $first[1]),
                static fn(Select $select, $pair) => $select->andOrderBy(
                    $pair[0],
                    $pair[1],
                ),
            ),
            static fn() => $select,
        );

        if (\is_null($this->following)) {
            return $select;
        }

        $following = $this->following;

        $specification = $this->columns->match(
            static fn($first, $rest) => self::where($following, $first, $rest),
            static fn() => throw new \LogicException,
        );

        return $select->andWhere($specification);
    }

    public static function of(
        Column\Name|Column\Name\Namespaced $column,
        Direction $direction,
    ): self {
        return new self(Sequence::of([$column, $direction]), null);
    }

    public function and(
        Column\Name|Column\Name\Namespaced $column,
        Direction $direction,
    ): self {
        return new self(
            ($this->columns)([$column, $direction]),
            $this->following,
        );
    }

    public function following(Row $following): self
    {
        return new self(
            $this->columns,
            $following,
        );
    }

    /**
     * @param array{Column\Name|Column\Name\Namespaced, Direction} $pair
     * @param Sequence<array{Column\Name|Column\Name\Namespaced, Direction}> $rest
     */
    private static function where(
        Row $following,
        array $pair,
        Sequence $rest,
    ): Specification {
        [$column, $direction] = $pair;
        [$property, $column] = self::name($column);
        $sign = match ($direction) {
            Direction::asc => Sign::moreThan,
            Direction::desc => Sign::lessThan,
        };
        /** @var mixed */
        $value = $following
            ->column($column)
            ->attempt(static fn() => new \LogicException("Missing column $column"))
            ->unwrap();
        $specification = Property::of($property, $sign, $value);

        return $rest->match(
            static fn($next, $rest) => $specification->or(
                Property::of($property, Sign::equality, $value)->and(
                    self::where($following, $next, $rest),
                ),
            ),
            static fn() => $specification,
        );
    }

    /**
     * @return array{non-empty-string, non-empty-string}
     */
    private static function name(Column\Name|Column\Name\Namespaced $column): array
    {
        if ($column instanceof Column\Name) {
            return [
                $column->toString(),
                $column->toString(),
            ];
        }

        $table = $column->table();
        $tableProperty = match (true) {
            $table instanceof Table\Name => $table->toString(),
            $table instanceof Table\Name\Aliased => $table->name()->toString(),
        };

        return [
            \sprintf(
                '%s.%s',
                $tableProperty,
                $column->column()->toString(),
            ),
            $column->column()->toString(),
        ];
    }
}
