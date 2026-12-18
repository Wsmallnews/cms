<?php

namespace Wsmallnews\Cms\Filament\Resources\NavigationTypes\Pages;

use Filament\Resources\Pages\CreateRecord;
use Wsmallnews\Cms\Filament\Resources\NavigationTypes\NavigationTypeResource;
use Wsmallnews\Support\Filament\Resources\Concerns\Pages\ForwardsResourceDataSpace;

class CreateNavigationType extends CreateRecord
{
    use ForwardsResourceDataSpace;

    protected static string $resource = NavigationTypeResource::class;

    /**
     * Mutate the form data before creating a record.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // 合并数据空间参数
        $data = array_merge($data, static::getDataSpace());

        return parent::mutateFormDataBeforeCreate($data);
    }
}
