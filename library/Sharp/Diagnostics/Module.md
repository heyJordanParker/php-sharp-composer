# Sharp.Diagnostics

It says how long each step of a program takes on an idle computer.

## Public API
- `ActivitySource.startActivity(name, cores, limit)`, an effect a class takes in its constructor, gives an `Activity`.
- `Activity.addWork(allCores, slowestCore)` adds work another program counted, and moves it out of the step's waits.
- `Activity.dispose()` ends the step.
- A step past its `limit` throws `Sharp.TimeoutException`.

## Depends on
- `Sharp.Time`.
