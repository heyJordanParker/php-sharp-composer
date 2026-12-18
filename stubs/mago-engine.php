<?php

// The functions mago's embedded engine defines for the extension hosts it runs.

namespace Mago\Engine;

/**
 * Asks mago `$question` from inside a call mago made, and gives its answer.
 */
function ask(string $question, mixed ...$arguments): mixed {}

/**
 * How many classes, interfaces and traits the interpreter declared.
 */
function class_count(): int {}
