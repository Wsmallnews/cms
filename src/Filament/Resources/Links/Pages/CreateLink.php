<?php

namespace Wsmallnews\Cms\Filament\Resources\Links\Pages;

use Filament\Resources\Pages\CreateRecord;
use Wsmallnews\Cms\Filament\Resources\Links\LinkResource;
use Wsmallnews\Support\Filament\Resources\Concerns\Pages\ForwardsResourceDataSpace;

class CreateLink extends CreateRecord
{
    use ForwardsResourceDataSpace;

    protected static string $resource = LinkResource::class;

    /**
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
