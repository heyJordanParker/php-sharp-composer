# Terminal

## Time a program's steps
Sees: when the program ends, a table on standard error. Its first line names the command the developer typed and holds the whole program. Each step has a line, a step inside another stands under it, and steps of one name are one line.

```text
                        all cores   slowest core   waits    time
sharp run, on 1 core         1.2s           1.2s    3.0s    4.2s
  restore                    0.2s           0.2s    3.0s    3.2s
  other                      1.0s           1.0s    0.0s    1.0s
```

Sees: where a server runs the program without `sharp`, the first line names the project, as `shop, on 1 core`, and one table prints when the server stops. (not built)
Goes to: the shell.
