<?php

namespace Wsmallnews\Cms\Filament\Pages;

use BackedEnum;
use Filament\Forms;
use Filament\Pages\SettingsPage;
use Filament\Schemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Wsmallnews\Cms\Settings\GeneralSettings;
use Wsmallnews\Media\Filament\Forms\FilePicker;
use Wsmallnews\Support\Filament\Concerns\AuthorizesPanelPage;
use Wsmallnews\Support\Filament\Concerns\CanBeConfigured;
use Wsmallnews\Support\Filament\Pages\PageConfiguration;
use Wsmallnews\Support\Support\Utils as SupportUtils;

class GeneralSetting extends SettingsPage
{
    use AuthorizesPanelPage;
    use CanBeConfigured;

    protected static ?string $configurationClass = PageConfiguration::class;

    // Stated here, not left to the class name: another module's settings page would otherwise default to the same slug
    protected static ?string $slug = 'general-setting';

    protected static string $settings = GeneralSettings::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string | BackedEnum | null $activeNavigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 5;

    public function canEdit(): bool
    {
        return $this->canPanelPermission('update');
    }

    public static function getNavigationLabel(): string
    {
        // 覆盖 CanBeConfigured 中的 getNavigationLabel
        return static::getConfigurationValue('navigationLabel') ?? __('sn-cms::cms.general_setting_page.navigation_label');
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel() ?? __('sn-cms::cms.general_setting.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Schemas\Components\Tabs::make('general_setting_tabs')
                    ->tabs([
                        Schemas\Components\Tabs\Tab::make(__('sn-cms::cms.general_setting.site_section'))
                            ->icon(Heroicon::OutlinedHome)
                            ->schema([
                                Schemas\Components\Section::make()
                                    ->schema([
                                        Forms\Components\TextInput::make('site_name')
                                            ->label(__('sn-cms::cms.general_setting.site_name'))
                                            ->helperText(__('sn-cms::cms.general_setting.site_name_helper'))
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('site_slogan')
                                            ->label(__('sn-cms::cms.general_setting.site_slogan'))
                                            ->helperText(__('sn-cms::cms.general_setting.site_slogan_helper'))
                                            ->maxLength(255),
                                        FilePicker::make('logo')
                                            ->label(__('sn-cms::cms.general_setting.logo'))
                                            ->directory(SupportUtils::getFileDirectory('cms/settings'))
                                            ->storageOnly()
                                            ->acceptImages()
                                            ->storePath(),
                                        Forms\Components\ToggleButtons::make('logo_with_site_name')
                                            ->label(__('sn-cms::cms.general_setting.logo_with_site_name'))
                                            ->helperText(__('sn-cms::cms.general_setting.logo_with_site_name_helper'))
                                            ->boolean()
                                            ->grouped()
                                            ->default(true)
                                            ->inline(),
                                        FilePicker::make('favicon')
                                            ->label(__('sn-cms::cms.general_setting.favicon'))
                                            ->helperText(__('sn-cms::cms.general_setting.favicon_helper'))
                                            ->directory(SupportUtils::getFileDirectory('cms/settings'))
                                            ->storageOnly()
                                            ->acceptImages()
                                            ->ratio(1)
                                            ->storePath(),
                                        FilePicker::make('homepage_banner')
                                            ->label(__('sn-cms::cms.general_setting.homepage_banner'))
                                            ->directory(SupportUtils::getFileDirectory('cms/settings'))
                                            ->storageOnly()
                                            ->acceptImages()
                                            ->storePath(),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull(),
                            ]),
                        Schemas\Components\Tabs\Tab::make(__('sn-cms::cms.general_setting.seo_section'))
                            ->icon(Heroicon::OutlinedMagnifyingGlass)
                            ->schema([
                                Schemas\Components\Section::make()
                                    ->schema([
                                        Forms\Components\Textarea::make('seo_description')
                                            ->label(__('sn-cms::cms.general_setting.seo_description'))
                                            ->helperText(__('sn-cms::cms.general_setting.seo_description_helper'))
                                            ->rows(2)
                                            ->maxLength(500),
                                        FilePicker::make('default_og_image')
                                            ->label(__('sn-cms::cms.general_setting.default_og_image'))
                                            ->helperText(__('sn-cms::cms.general_setting.default_og_image_helper'))
                                            ->directory(SupportUtils::getFileDirectory('cms/settings'))
                                            ->storageOnly()
                                            ->acceptImages()
                                            ->ratio(1.91)
                                            ->storePath(),
                                        Forms\Components\Textarea::make('analytics_code')
                                            ->label(__('sn-cms::cms.general_setting.analytics_code'))
                                            ->helperText(__('sn-cms::cms.general_setting.analytics_code_helper'))
                                            ->rows(4)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull(),
                            ]),
                        Schemas\Components\Tabs\Tab::make(__('sn-cms::cms.general_setting.basic_info'))
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->schema([
                                Schemas\Components\Section::make()
                                    ->schema([
                                        Forms\Components\TextInput::make('wechat')
                                            ->label(__('sn-cms::cms.general_setting.wechat')),
                                        Forms\Components\TextInput::make('phone')
                                            ->label(__('sn-cms::cms.general_setting.phone')),
                                        Forms\Components\TextInput::make('email')
                                            ->label(__('sn-cms::cms.general_setting.email')),
                                        Forms\Components\TextInput::make('work_time')
                                            ->label(__('sn-cms::cms.general_setting.work_time'))
                                            ->helperText(__('sn-cms::cms.general_setting.work_time_helper')),
                                        Forms\Components\TextInput::make('address')
                                            ->label(__('sn-cms::cms.general_setting.address'))
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull(),
                                Schemas\Components\Section::make(__('sn-cms::cms.general_setting.qrcode_section'))
                                    ->schema([
                                        FilePicker::make('wechat_qrcode')
                                            ->label(__('sn-cms::cms.general_setting.wechat_qrcode'))
                                            ->directory(SupportUtils::getFileDirectory('cms/settings'))
                                            ->storageOnly()
                                            ->acceptImages()
                                            ->ratio(1)
                                            ->storePath(),
                                        FilePicker::make('wechat_official_qrcode')
                                            ->label(__('sn-cms::cms.general_setting.wechat_official_qrcode'))
                                            ->directory(SupportUtils::getFileDirectory('cms/settings'))
                                            ->storageOnly()
                                            ->acceptImages()
                                            ->ratio(1)
                                            ->storePath(),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull(),
                            ]),
                        Schemas\Components\Tabs\Tab::make(__('sn-cms::cms.general_setting.legal_section'))
                            ->icon(Heroicon::OutlinedShieldCheck)
                            ->schema([
                                Schemas\Components\Section::make()
                                    ->schema([
                                        Forms\Components\TextInput::make('copyright')
                                            ->label(__('sn-cms::cms.general_setting.copyright')),
                                        Forms\Components\TextInput::make('copytime')
                                            ->label(__('sn-cms::cms.general_setting.copytime')),
                                        Forms\Components\TextInput::make('beian_no')
                                            ->label(__('sn-cms::cms.general_setting.beian_no')),
                                        Forms\Components\TextInput::make('beian_url')
                                            ->label(__('sn-cms::cms.general_setting.beian_url')),
                                        Forms\Components\TextInput::make('beian_police_no')
                                            ->label(__('sn-cms::cms.general_setting.beian_police_no')),
                                        Forms\Components\TextInput::make('beian_police_url')
                                            ->label(__('sn-cms::cms.general_setting.beian_police_url')),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
