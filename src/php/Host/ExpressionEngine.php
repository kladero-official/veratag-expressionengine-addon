<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Host;

use ExpressionEngine\Legacy\Facade;
use ExpressionEngine\Service\Encrypt\Encrypt;
use ExpressionEngine\Service\Permission\Permission;
use ExpressionEngine\Service\URL\URLFactory;
use VeraTag\ExpressionEngine\Domain\DomainError;

/** The one place that reads the host's untyped service locator and checks what it hands out. */
final class ExpressionEngine
{
    public static function config(): \EE_Config
    {
        $service = self::loaded('config');
        return $service instanceof \EE_Config ? $service : throw self::unavailable('config');
    }

    public static function database(): \CI_DB_driver
    {
        $service = self::loaded('db');
        return $service instanceof \CI_DB_driver ? $service : throw self::unavailable('database');
    }

    // These methods live on the concrete driver, which the host's own types cannot express.
    public static function driverCall(string $method, string ...$arguments): mixed
    {
        $call = [self::database(), $method];
        return is_callable($call) ? $call(...$arguments) : throw self::unavailable('database ' . $method);
    }

    public static function session(): \EE_Session
    {
        $service = self::loaded('session');
        return $service instanceof \EE_Session ? $service : throw self::unavailable('session');
    }

    public static function extensions(): \EE_Extensions
    {
        $service = self::loaded('extensions');
        return $service instanceof \EE_Extensions ? $service : throw self::unavailable('extensions');
    }

    public static function permission(): Permission
    {
        $service = ee('Permission');
        return $service instanceof Permission ? $service : throw self::unavailable('Permission');
    }

    public static function controlPanelUrls(): URLFactory
    {
        $service = ee('CP/URL');
        return $service instanceof URLFactory ? $service : throw self::unavailable('CP/URL');
    }

    public static function encryption(): Encrypt
    {
        $service = ee('Encrypt');
        return $service instanceof Encrypt ? $service : throw self::unavailable('Encrypt');
    }

    // The host documents these as strings but returns false when a value is missing, so callers check the type.
    public static function configItem(string $key): mixed
    {
        return self::config()->item($key);
    }

    public static function controlPanelUrl(string $path): mixed
    {
        return self::controlPanelUrls()->make($path)->compile();
    }

    public static function constant(string $name): string
    {
        $value = defined($name) ? \constant($name) : null;
        return is_string($value) ? $value : throw self::unavailable($name);
    }

    // The host attaches its libraries to its facade at runtime, so the value is untyped until checked.
    private static function loaded(string $name): mixed
    {
        $facade = ee();
        return $facade instanceof Facade ? $facade->get($name) : throw self::unavailable($name);
    }

    private static function unavailable(string $name): DomainError
    {
        return new DomainError('veratag_host', 'ExpressionEngine service unavailable: ' . $name . '.', 500);
    }
}
