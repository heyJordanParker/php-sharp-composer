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
$vendorDirs = ClassLoader::getRegisteredLoaders();
$classMap = [];
if (isset($vendorDirs[$ownVendorDir])) {
    $classMap = @include $ownVendorDir . '/composer/autoload_sharp.php';
    if ($classMap === false || (@include_once $ownVendorDir . '/composer/autoload_sharp_exports.php') === false) {
        throw new Error("This project's Composer didn't run the PHP# plugin, which writes vendor/composer/autoload_sharp.php. Allow heyjordanparker/php-sharp-composer in composer.json's config.allow-plugins, then run composer install.");
    }
    unset($vendorDirs[$ownVendorDir]);
}
foreach (array_keys($vendorDirs) as $vendorDir) {
    if (is_file($file = $vendorDir . '/composer/autoload_sharp.php')) {
        $classMap += require $file;
    }
    if (is_file($file = $vendorDir . '/composer/autoload_sharp_exports.php')) {
        require_once $file;
    }
}

// A file declares more than its own class: an interface's file declares the trait of its default bodies, spec section
// 22, and an enum's file the class of each case that carries data. A name the file already read lacks, as the Defaults
// trait of an interface without a default body, reads it no second time.
$includeFile = Closure::bind(static function (string $file): void {
    function_exists('Sharp\Internal\requireNative')
        || throw new Error('This project needs the PHP# engine, and this is plain PHP. Install php-sharp, or run the ghcr.io/heyjordanparker/php-sharp image.');
    include_once $file;
}, null, null);

$findFile = static function (string $class): ?string {
    $path = strtr($class, '\\', DIRECTORY_SEPARATOR) . '.sharp';

    foreach (ClassLoader::getRegisteredLoaders() as $loader) {
        if ($loader->isClassMapAuthoritative()) {
            continue;
        }

        $files = [];
        $prefixes = $loader->getPrefixesPsr4();
        $namespace = $class;
        while (false !== $end = strrpos($namespace, '\\')) {
            $namespace = substr($namespace, 0, $end);
            foreach ($prefixes[$namespace . '\\'] ?? [] as $dir) {
                $files[] = $dir . DIRECTORY_SEPARATOR . substr($path, $end + 1);
            }
        }
        foreach ($loader->getFallbackDirsPsr4() as $dir) {
            $files[] = $dir . DIRECTORY_SEPARATOR . $path;
        }

        foreach ($files as $file) {
            if (file_exists($file)) {
                return $file;
            }
        }
    }

    return null;
};

spl_autoload_register(static function (string $class) use ($includeFile, $classMap, $findFile): void {
    static $missing = [];
    if (isset($missing[$class])) {
        return;
    }

    if (isset($classMap[$class])) {
        $includeFile($classMap[$class]);

        return;
    }

    // A case of an enum that carries data runs as a class its enum's file declares, as App\PaymentResult\Paid in
    // App/PaymentResult.sharp. That file is read only when no file has the class's own name and the enum is not
    // loaded yet.
    $enum = substr($class, 0, (int) strrpos($class, '\\'));
    $file = $findFile($class) ?? ($enum !== '' && !class_exists($enum, false) ? $findFile($enum) : null);
    if ($file !== null) {
        $includeFile($file);

        return;
    }

    $missing[$class] = true;
});
