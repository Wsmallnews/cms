<?php

namespace Wsmallnews\Cms\Filament\Resources\Links\Schemas;

use Filament\Forms;
use Filament\Schemas;
use Filament\Schemas\Schema;
use Wsmallnews\Cms\Enums\LinkStatus;
use Wsmallnews\Media\Filament\Forms\FilePicker;
use Wsmallnews\Support\Filament\Forms\FormComponents;
use Wsmallnews\Support\Support\Utils as SupportUtils;

class LinkForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Schemas\Components\Section::make(__('sn-cms::cms.link_form.basic_info'))->schema([
                Forms\Components\TextInput::make('name')
                    ->label(__('sn-cms::cms.link_form.name'))
                    ->placeholder(__('sn-cms::cms.link_form.name_placeholder'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('url')
                    ->label(__('sn-cms::cms.link_form.url'))
                    ->placeholder(__('sn-cms::cms.link_form.url_placeholder'))
                    ->url()
                    ->required()
                    ->maxLength(255),
                FilePicker::make('logo')
                    ->label(__('sn-cms::cms.link_form.logo'))
                    ->directory(SupportUtils::getFileDirectory('cms/links'))
                    ->storageOnly()
                    ->acceptImages()
                    ->storePath(),
                Forms\Components\TextInput::make('group_name')
                    ->label(__('sn-cms::cms.link_form.group_name'))
                    ->placeholder(__('sn-cms::cms.link_form.group_name_placeholder'))
                    ->maxLength(255),
                FormComponents::orderColumnInput(),
                Forms\Components\Toggle::make('nofollow')
                    ->label(__('sn-cms::cms.link_form.nofollow'))
                    ->helperText(__('sn-cms::cms.link_form.nofollow_helper'))
                    ->default(false)
                    ->inline(false),
                FormComponents::enumsToggleButtons(LinkStatus::class),
            ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }
}
