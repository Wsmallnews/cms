<?php

namespace Wsmallnews\Cms;

use BadMethodCallException;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Wsmallnews\Category\Filament\CategoryBundle;
use Wsmallnews\Category\Filament\Resources\CategoryTypes\CategoryTypeResource;
use Wsmallnews\Cms\Support\Utils;
use Wsmallnews\Support\Filament\Concerns\RegistersSites;
use Wsmallnews\Support\Filament\SupportBundle;

class CmsPlugin implements Plugin
{
    use RegistersSites;

    public function getId(): string
    {
        return 'sn-cms';
    }

    public function register(Panel $panel): void
    {
        // 站点由 panel 派生，cms 只决定自己的前端入口（前缀/域名/guard）。
        // 没声明 frontend 时按插件短名 "cms" 挂一个即可。
        if ($this->frontendConfig === null) {
            $this->frontend();
        }

        if (! $this->hasBundle(SupportBundle::class)) {
            $this->bundle(SupportBundle::make()->partition('cms'));
        }

        if (! $this->hasBundle(CategoryBundle::class)) {
            $this->bundle(CategoryBundle::make()->partition('cms')->except([CategoryTypeResource::class]));
        }

        $this->registerSiteComponents($panel);
    }

    public function boot(Panel $panel): void
    {
        //
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(static::class)->getId());

        return $plugin;
    }

    public function __call(string $method, array $arguments): mixed
    {
        if (method_exists(Utils::class, $method)) {
            return Utils::$method(...$arguments);
        }

        throw new BadMethodCallException("Method {$method} does not exist on CmsPlugin");
    }
}
