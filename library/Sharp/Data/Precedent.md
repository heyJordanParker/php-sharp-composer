# Sharp.Data

Entity Framework Core 10, for `DbContext` and everything it reaches.

Deviations:
- A column picked at run time is `property.get(entity)`, and a filter's name is a case of an enum. There both are strings.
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
