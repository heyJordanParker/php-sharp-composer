# Sharp.Data

Drizzle ORM, for `Database`, its query and write builders, and everything they reach.

Deviations:
- A class maps to a table by attributes: `[Table]`, `[Key]`, `[ForeignKey]`, `[InverseProperty]`, `[UsingEntity]`, `[ToJson]` and `[Tag]`, because the compiler and `sharp migrations add` read a class without running the app. There a schema is objects the program builds.
- A read gives objects of the app's classes, and `include` loads a relation into them. There a query gives plain rows.
- `updateRow(row)` and `deleteRow(row)` write one row found by its key. There the caller writes the key's condition.
- `returning` works on MySQL, which gives no row back from a write: the rows are read with a second statement in the same transaction. There MySQL gives `$returningId()` alone.
- A global query filter is declared in a `DbModel`, which a driver takes as `model:`.
- `DbStatementInterceptor` runs around each statement that writes rows, and `DbTransactionInterceptor` before a commit, with each row's `RowChange`.
- A transaction that the database refuses runs again, and `emit` inside one waits for the commit.
- `readTransaction` reads one moment, and refuses writes.
- A family of classes shares one table, and a property that holds one of several cases is stored in columns of that table.
- A write that breaks a unique index or a foreign key throws `SaveChangesError`, which names the class and its properties.

A `Regex` in a lambda follows the database's own rules, as there.

`Cache` copies ASP.NET Core's `HybridCache`, `Locks` Laravel's database locks, and `PostgresDatabase.listen` PostgreSQL's `LISTEN`.

## Left out

`Database.query`, `Database.scalar` and `Database.execute` run the SQL of each of these.

- A query that selects another shape than its class, a join, a grouping, an aggregate beside `count`, a union and a common table expression.
- A relation of a relation in one `include`, a filter inside one, and two lists in one query. Each list has its own query.
- A view, a sequence, a column's default from the database, a check constraint, and an index with a filter or an order of its own. A migration writes each as SQL.
- A prepared statement kept by the app, read replicas, and a schema pushed to a database without a migration.
