# Sharp.Diagnostics

- .NET's `System.Diagnostics.Activity`.
  - Deviation: it counts work and waits <- .NET subtracts two clock readings.
  - Deviation: it takes a limit <- .NET limits a call apart, by `WaitAsync`, which throws the same `TimeoutException`.
  - Deviation: `ActivitySource` is an effect a class takes in its constructor, as `Clock` is <- a static one hides what a class uses.
