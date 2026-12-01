<?php

declare(strict_types=1);

use Composer\Autoload\ClassLoader;

// The container reads the library's module at its first lookup, so naming it reads nothing yet. Composer's own process
// names it too, where a script, as a post-autoload-dump callback, reaches a PHP# class. The engine checks the library
// each compiled file was built for as it loads the file, so an engine the library wasn't built for refuses the first
// PHP# class, with the library's version.
if (function_exists('Sharp\Internal\readModule')) {
    \Sharp\Internal\readModule(__DIR__ . '/library/Sharp/Module.sharp');
}

// Spec section 23: the global functions `[Export]` methods give, which the plugin writes at each dump, are declared here,
// before the app's own code and before a library that requires PHP# loads.
$ownVendorDir = dirname(__DIR__, 2);
$loaders = ClassLoader::getRegisteredLoaders();
@include_once $ownVendorDir . '/composer/autoload_sharp_exports.php';
foreach (array_keys($loaders) as $vendorDir) {
    if ($vendorDir === $ownVendorDir) {
        continue;
    }
    if (is_file($file = $vendorDir . '/composer/autoload_sharp_exports.php')) {
        require_once $file;
    }
}

$classMap = (@include $ownVendorDir . '/composer/autoload_sharp.php') ?: [];
if (function_exists('Sharp\Internal\requireNative')) {
    if (isset($loaders[$ownVendorDir])) {
        $loaders[$ownVendorDir]->addClassMap($classMap);
    }
} else {
    spl_autoload_register(static function (string $class) use ($classMap): void {
        if (isset($classMap[$class])) {
            require __DIR__ . '/require-engine.php';
        }
    });
}
