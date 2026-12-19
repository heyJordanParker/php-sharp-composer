<?php

declare(strict_types=1);

use Composer\Autoload\ClassLoader;

// The library loads once a process, the copy that ships with sharp first, so a copy of it a project's vendor/ holds,
// which Composer's autoloader would load too, reads nothing.
if (defined('SHARP_LIBRARY')) {
    return;
}
define('SHARP_LIBRARY', __DIR__);

// The container reads the library's module at its first lookup, so naming it reads nothing yet. Composer's own process
// names it too, where a script, as a post-autoload-dump callback, reaches a PHP# class. The engine checks the library
// each compiled file was built for as it loads the file, so an engine the library wasn't built for refuses the first
// PHP# class, with the library's version.
if (function_exists('Sharp\Internal\readModule')) {
    \Sharp\Internal\readModule(__DIR__ . '/library/Sharp/Module.sharp');
}

// Each project whose Composer autoloader is registered, and the one this package is installed in, by the folder of its
// root package as Composer's installed.php records it, and each project whose .sharp/autoload.php named itself in
// $GLOBALS['sharpProjects'] before it required this file, as a project with no vendor/ folder does. sharp build writes
// each project's class map and exported functions into its .sharp folder.
$projects = [];
$composer = class_exists(ClassLoader::class, false);
foreach ([dirname(__DIR__, 2), ...($composer ? array_keys(ClassLoader::getRegisteredLoaders()) : [])] as $vendorDir) {
    if (is_file($file = $vendorDir . '/composer/installed.php')) {
        $root = (require $file)['root']['install_path'];
        $projects[realpath($root) ?: $root] = true;
    }
}
foreach ($GLOBALS['sharpProjects'] ?? [] as $root) {
    $projects[realpath($root) ?: $root] = true;
}
$projects = array_keys($projects);

// Spec section 23: the global functions `[Export]` methods give are declared here, before the app's own code and before
// a library that requires PHP# loads.
foreach ($projects as $project) {
    if (is_file($file = $project . '/.sharp/exports.php')) {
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
    if (str_starts_with($class, 'Sharp\\Psr\\')) {
        return is_file($file = __DIR__ . '/src/Psr/' . strtr(substr($class, 10), '\\', '/') . '.php') ? $file : null;
    }
    if (str_starts_with($class, 'Sharp\\') && is_file($file = __DIR__ . '/library/' . $path)) {
        return $file;
    }

    foreach (class_exists(ClassLoader::class, false) ? ClassLoader::getRegisteredLoaders() : [] as $loader) {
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

// The class maps are read at the first lookup, so a fresh clone whose first compile runs after this file loads finds
// its classes.
spl_autoload_register(static function (string $class) use ($includeFile, $projects, $findFile): void {
    static $missing = [];
    static $classMap = null;
    if (isset($missing[$class])) {
        return;
    }

    $classMap ??= array_merge(...array_map(
        static fn (string $project): array => is_file($file = $project . '/.sharp/classes.php') ? require $file : [],
        $projects,
    ));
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
