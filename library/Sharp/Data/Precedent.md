# Sharp.Data

Entity Framework Core 10, for `DbContext` and everything it reaches.

Deviations:
- A column picked at run time is `property.get(entity)`, and a filter's name is a case of an enum. There both are strings.
- Every `List` of entities names its relation: `[InverseProperty]` for one to many, `[UsingEntity]` for many to many. There a convention finds it. `[UsingEntity(typeof(PostLabel))]` is its `UsingEntity<PostLabel>()`, and the class between has a key of its own, as every entity does.
- `[ToJson]` is an attribute, because the compiler and `sharp migrations add` read a class without running the app. There it is a call in `OnModelCreating`.
- A property that holds one of several cases is stored as a class hierarchy in one table is there.
- `[Tag]` and `[Key]` name the classes of one table, as they name every family. There it is `HasDiscriminator`.
- Two classes of a family that name a property alike share its column. There each gets a column of its own.
- A struct with a backing type is stored as its value. There it is `HasConversion`.
- `transactionCommitting` takes every change of the transaction as `TransactionChanges`. There each save clears the changes, and the event data doesn't hold them.
- `savedChanges` runs inside the transaction, takes what that save changed, and doesn't run after an empty save. There it always runs.
- A row set to `Modified` writes only the columns that differ. There it writes every column.
- `reload` of a row that is gone throws. There the object becomes detached, a state that PHP# has not.
- `connectionOpened` runs once for each scope, because a `Database` keeps its connection for the scope. There a connection opens for each operation.
- `readTransaction` is `BeginTransaction(IsolationLevel.Snapshot)`, and it only reads.
- Code after the commit listens to an event. There it is `TransactionCommitted`.
- `fromSql` takes its values as a list, as `Database.query` does. There it takes an interpolated string.
- `executeUpsert` is version 12's, from the design its team posted, since 10 has none. There it is two overloads. A PHP# class has one method per name, so here one method takes `buildMatch` as an argument that may be left out.

A `Regex` in a lambda follows the database's own rules, as there.

`Cache` copies ASP.NET Core's `HybridCache`, and `Locks` Laravel's database locks.

## Left out

A page of Entity Framework Core's documentation that isn't named here has a form in PHP#, or tells of one database that PHP# has no driver for.

### A class and its columns

- A table for each class of a family (TPT and TPC).
- An owned type, two classes in one table, and one class in two tables. A struct in a class stores its fields in columns of the same row.
- A class with no key, a view, and a query as a class. `Database.query` reads those rows.
- A relation that points at another column than the primary key. A `filter` on that column reads those rows.
- A shadow property. Each column has a property, which may be `private`.
- A field as a column.
- A sequence, a value generator, and a column's default from the database. The property's initial value is its default.
- `[ConcurrencyCheck]` and `[Timestamp]`. A transaction and `FOR UPDATE` guard a row.
- A value comparer. PHP# compares what each column stores.
- Spatial types.
- Data that a migration keeps in step with the model. A migration runs SQL.
- A model that changes while the app runs, and a rule for many classes at once.
- An index with a filter or an order of its own, a check constraint, and a comment. A migration writes each as SQL.

### A query

- `Select` into another shape, `GroupBy`, `Join`, `SelectMany`, `Distinct`, `Union`, `Sum`, `Min`, `Max` and `Average`. `Database.query` and `Database.scalar` run that SQL.
- `Single` and `Last`. `first` with a filter or the opposite order reads that row.
- `Find`, which reads no row that is tracked. `filter` on the key reads one, and `entry(…).reload()` brings its newest values.
- `AsNoTracking`. Each entity a query gives is tracked.
- `ThenInclude`, a filter in an `Include`, two lists in one query, and a split query. Each list has its own query.
- A relation that loads when it is read. Reading one that no query loaded throws.
- `EF.Functions`, and a function of the database in a lambda. `fromSql` holds it.
- A tag on a query's SQL, a compiled query, and a stream of rows.

### A save

- `Attach`, `Update`, and `ChangeTracker.Clear`. A row is read before it is changed.
- A savepoint. A `transaction` in another runs in the open one.
- An `ExecutionStrategy` of the app's own. `transaction` runs again after a conflict.
- An event for each state change, and the interceptors for a command, a query's rows and a model.

### Around it

- `EnsureCreated`, classes written from a database, a migration as a program or as an SQL script.
- A provider of the app's own, and an in-memory one. A test opens SQLite in memory.
- Two contexts that share a pool.
