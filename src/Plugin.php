<?php

declare(strict_types=1);

namespace PhpSharp\Composer;

use Composer\Composer;
use Composer\EventDispatcher\EventSubscriberInterface;
use Composer\IO\IOInterface;
use Composer\Plugin\PluginInterface;
use Composer\Script\Event;
use Composer\Script\ScriptEvents;

final class Plugin implements PluginInterface, EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [ScriptEvents::POST_AUTOLOAD_DUMP => [['installMago'], ['checkEngine']]];
    }

    /**
     * Installs sharp's binary for the installed heyjordanparker/mago-sharp, so its `vendor/bin/sharp` runs sharp with no
     * PHP, as MagoBinary explains. A project without mago-sharp installs nothing.
     */
    public function installMago(Event $event): void
    {
        $composer = $event->getComposer();
        $mago = $composer->getRepositoryManager()->getLocalRepository()->findPackage('heyjordanparker/mago-sharp', '*');
        if ($mago === null) {
            return;
        }

        MagoBinary::install(
            ltrim($mago->getPrettyVersion(), 'v'),
            (string) $composer->getInstallationManager()->getInstallPath($mago),
            $event->getIO(),
        );
    }

    /**
     * Composer runs on any engine, so a library the engine was not built for is an error line, and Composer goes on.
     * An update runs the new version's plugin here, which Composer's own autoloader can't: it skips the new version's
     * autoload.php, whose files identifier stays the same.
     */
    public function checkEngine(Event $event): void
    {
        if (!function_exists('Sharp\Internal\requireNative')) {
            return;
        }

        ['fingerprint' => $fingerprint, 'bodies' => $bodies] = require dirname(__DIR__) . '/native.php';
        $installed = $event->getComposer()->getRepositoryManager()->getLocalRepository()->findPackage('heyjordanparker/php-sharp-composer', '*');
        try {
            \Sharp\Internal\requireNative($fingerprint, $bodies, $installed?->getPrettyVersion() ?? '');
        } catch (\Error $refusal) {
            $event->getIO()->writeError('<error>' . $refusal->getMessage() . '</error>');
        }
    }

    public function activate(Composer $composer, IOInterface $io): void
    {
    }

    public function deactivate(Composer $composer, IOInterface $io): void
    {
    }

    public function uninstall(Composer $composer, IOInterface $io): void
    {
    }
}
