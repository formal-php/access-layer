<?php
declare(strict_types = 1);

namespace Properties\Formal\AccessLayer;

use Formal\AccessLayer\{
    Connection as Concrete,
    Query\CreateTable,
    Query\DropTable,
    Table\Name,
    Table\Column,
};
use Innmind\BlackBox\{
    Set,
    Property,
    Properties,
};

final class Connection
{
    /**
     * @return Set<Properties>
     */
    public static function any(): Set
    {
        return Set::properties(...\array_map(
            static fn($class) => [$class, 'any'](),
            self::list(),
        ))->toSet();
    }

    /**
     * @return list<class-string<Property>>
     */
    public static function list(): array
    {
        return [
            Connection\AllowToStartTwoQueriesInParallel::class,
            Connection\AnInvalidQueryMustThrow::class,
            Connection\AnInvalidLazyQueryMustThrow::class,
            Connection\AnInvalidLazySelectMustThrow::class,
            Connection\AQueryWithoutTheCorrectNumberOfParametersMustThrow::class,
            Connection\MustThrowWhenValueDoesntFitTheSchema::class,
            Connection\Insert::class,
            Connection\InsertSelect::class,
            Connection\MultipleInsertsAtOnce::class,
            Connection\ParametersCanBeBoundByName::class,
            Connection\ParametersCanBeBoundByIndex::class,
            Connection\ContentInsertedAfterStartOfTransactionIsAccessible::class,
            Connection\ContentIsAccessibleAfterCommit::class,
            Connection\ContentIsNotAccessibleAfterRollback::class,
            Connection\CommittingAnUnstartedTransactionMustThrow::class,
            Connection\RollbackingAnUnstartedTransactionMustThrow::class,
            Connection\ParameterTypesCanBeSpecified::class,
            Connection\CreateTable::class,
            Connection\CreateTableWithPrimaryKey::class,
            Connection\CreateTableWithForeignKey::class,
            Connection\CreatingSameTableTwiceMustThrow::class,
            Connection\CreateTableIfNotExists::class,
            Connection\CanDropUnknownDatabaseIfNotExists::class,
            Connection\DroppingUnknownDatabaseMustThrow::class,
            Connection\SelectEverything::class,
            Connection\SelectCount::class,
            Connection\SelectColumns::class,
            Connection\SelectAliasedColumns::class,
            Connection\SelectWhere::class,
            Connection\SelectWhereStartsWith::class,
            Connection\SelectWhereEndsWith::class,
            Connection\SelectWhereContains::class,
            Connection\SelectWhereIn::class,
            Connection\SelectWhereInNothing::class,
            Connection\SelectWhereInQuery::class,
            Connection\SelectOffset::class,
            Connection\SelectLimit::class,
            Connection\SelectOrder::class,
            Connection\SelectMultiOrder::class,
            Connection\SelectCursor::class,
            Connection\SelectValues::class,
            Connection\Update::class,
            Connection\UpdateSpecificRow::class,
            Connection\Delete::class,
            Connection\DeleteWithAlias::class,
            Connection\DeleteSpecificRow::class,
        ];
    }

    public static function seed(Concrete $connection): void
    {
        $_ = $connection(DropTable::ifExists(Name::of('test')));
        $_ = $connection(DropTable::ifExists(Name::of('test_values')));
        $_ = $connection(CreateTable::named(
            Name::of('test'),
            Column::of(Column\Name::of('id'), Column\Type::char(36)),
            Column::of(Column\Name::of('username'), Column\Type::varchar(255)),
            Column::of(Column\Name::of('registerNumber'), Column\Type::bigint()),
        )->primaryKey(Column\Name::of('id')));
        $_ = $connection(CreateTable::named(
            Name::of('test_values'),
            Column::of(Column\Name::of('id'), Column\Type::char(36)),
            Column::of(Column\Name::of('value'), Column\Type::varchar(255)),
        ));
    }
}
