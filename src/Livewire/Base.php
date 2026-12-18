<?php

namespace Wsmallnews\Cms\Livewire;

use Wsmallnews\Cms\Livewire\Concerns\HasCmsConfig;
use Wsmallnews\Cms\Livewire\Concerns\HasThemeView;
use Wsmallnews\Cms\Support\FrontendUtils;
use Wsmallnews\Support\Livewire\Base as BaseComponent;

class Base extends BaseComponent
{
    use HasCmsConfig;
    use HasThemeView;

    /** Named route URL of the current cms frontend; page-level components only. */
    public function snRoute(string $routeName, mixed $parameters = [], bool $absolute = true): string
    {
        return FrontendUtils::route($routeName, $parameters, $absolute);
    }
}
