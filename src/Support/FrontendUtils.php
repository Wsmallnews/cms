<?php

declare(strict_types=1);

namespace Wsmallnews\Cms\Support;

use Wsmallnews\Support\Exceptions\InvalidSiteException;
use Wsmallnews\Support\Features\Site\Site;
use Wsmallnews\Support\Features\Site\SiteContext;

/**
 * CMS frontend helpers.
 *
 * The static entry for layouts, Blade container components, middleware, models,
 * and registration closures. Page components call `snRoute()`, which delegates
 * here; reusable Livewire components use ScopedBySite / HasCmsConfig instead.
 */
final class FrontendUtils
{
    /** Effective option of the current cms frontend (frontend options > config options defaults). */
    public static function getConfig(string $name, mixed $default = null): mixed
    {
        return self::site()->getFrontendOption(Utils::getPluginId(), $name, $default);
    }

    /**
     * Comment options of one module for the current site.
     *
     * @param  string  $module  Module name
     * @param  string|null  $key  Option key under the module
     * @param  mixed  $default  Default value if not found
     */
    public static function getCommentConfig(string $module, ?string $key = null, mixed $default = null): mixed
    {
        $modules = self::getConfig('comments', []);
        $moduleConfig = $modules[$module] ?? [];

        return filled($key) ? $moduleConfig[$key] ?? $default : $moduleConfig;
    }

    public static function getDefaultDarkMode(): string
    {
        return self::getConfig('themes.default_dark_mode', 'system');
    }

    public static function hasDarkMode(): bool
    {
        return self::getConfig('themes.dark_mode', false);
    }

    public static function hasDarkModeForced(): bool
    {
        return self::getConfig('themes.dark_mode_forced', false);
    }

    /** Named route URL of the current cms frontend, never another module's. */
    public static function route(string $routeName, mixed $parameters = [], bool $absolute = true): string
    {
        return self::site('route')->route(Utils::getPluginId(), $routeName, $parameters, $absolute);
    }

    /** Current cms frontend's site; another module's site is a programming error. */
    private static function site(string $operation = 'config'): Site
    {
        $site = app(SiteContext::class)->requireSite($operation);
        $pluginId = Utils::getPluginId();

        if ($site->frontend($pluginId) === null) {
            throw InvalidSiteException::configOutsideSite($pluginId, $site->id());
        }

        return $site;
    }
}
