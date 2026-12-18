<?php

namespace Wsmallnews\Cms\Support;

use Illuminate\Support\Facades\Route;
use Wsmallnews\Support\Features\Site\SiteContext;

/**
 * Builds the route-name options for the navigation form.
 *
 * Only routes registered for the owning module's frontend on the current site
 * are exposed; the stored value is the full route name and rendering resolves
 * it through sn_route() at render time, so the site's URL prefix follows the
 * live route table — nothing derived is baked into the node.
 *
 * The module comes from the registering page/resource configuration, because
 * one site may expose several frontends (cms, shop, ...) and the navigation
 * page registered by shop must offer shop routes, not cms routes.
 */
final class NavigationRouteOptions
{
    /** @return array<string, string> route name => "name (uri)" */
    public static function options(string $moduleId): array
    {
        $site = app(SiteContext::class)->site();

        if ($site === null || blank($moduleId)) {
            return [];
        }

        $prefix = $site->frontend($moduleId)?->routeNamePrefix;

        if (blank($prefix)) {
            return [];
        }

        $options = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $name = $route->getName();

            if (blank($name) || ! str_starts_with($name, $prefix)) {
                continue;
            }

            if (! in_array('GET', $route->methods(), true) || self::isTechnicalRoute($name)) {
                continue;
            }

            $options[$name] = "{$name}  ({$route->uri()})";
        }

        ksort($options);

        return $options;
    }

    protected static function isTechnicalRoute(string $name): bool
    {
        return str_ends_with($name, '.sitemap')
            || str_ends_with($name, '.feed')
            || str_ends_with($name, '.feed.show');
    }
}
