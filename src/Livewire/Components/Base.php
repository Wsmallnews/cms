<?php

namespace Wsmallnews\Cms\Livewire\Components;

use Wsmallnews\Cms\Livewire\Concerns\HasCmsConfig;
use Wsmallnews\Cms\Livewire\Concerns\HasThemeView;
use Wsmallnews\Support\Livewire\Base as BaseComponent;

/** Reusable component base; page-only helpers such as snRoute live on Livewire\Base. */
class Base extends BaseComponent
{
    use HasCmsConfig;
    use HasThemeView;
}
