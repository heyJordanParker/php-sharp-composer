# Terminal

## Time a program's steps
Sees: when the program ends, a table on standard error. Its first line names the command the developer typed and holds the whole program. Each step has a line, a step inside another stands under it, and steps of one name are one line.

```text
                        all cores   slowest core   waits    time
sharp run, on 1 core         1.2s           1.2s    3.0s    4.2s
  restore                    0.2s           0.2s    3.0s    3.2s
  other                      1.0s           1.0s    0.0s    1.0s
```

Sees: where a server runs the program without `sharp`, the first line names the project, as `shop, on 1 core`, and one table prints when the server stops.
Sees: a step past its limit throws where the program is, at its next loop turn, call or wait, and each program and query it waits for is ended. Its line shows `of 1.0s, ended`. A program that doesn't catch it prints `error: TimeoutException: The step "restore" was ended at its limit of 1.0s.`
Sees: the work a PostgreSQL or MySQL server did for a step counts as the step's. A step at its limit with a PostgreSQL query running is ended only if it is still past the limit without the time its server stood in line. Where the login may not read it, a line after the table says `by the clock: …` and names the `GRANT` or the statements that end it.
Goes to: the shell.
