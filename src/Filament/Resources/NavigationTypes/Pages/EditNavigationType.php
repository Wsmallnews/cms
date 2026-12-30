<?php

namespace Wsmallnews\Cms\Filament\Resources\NavigationTypes\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Wsmallnews\Cms\Filament\Pages\Navigation\Widgets\Navigation as NavigationWidget;
use Wsmallnews\Cms\Filament\Resources\NavigationTypes\NavigationTypeResource;
use Wsmallnews\Support\Filament\Resources\Concerns\Pages\ForwardsResourceDataSpace;

class EditNavigationType extends EditRecord
{
    use ForwardsResourceDataSpace;

    protected static string $resource = NavigationTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function getFooterWidgets(): array
    {
        $dataSpace = static::getDataSpace();

        return [
            NavigationWidget::make([
                'site' => $dataSpace['site'],
                'moduleId' => static::getModuleId(),
                'partition' => $dataSpace['partition'],
                'relatedPartition' => [
                    'pages' => static::getRelatedPartition('pages'),
                ],
            ]),
        ];
    }
}
