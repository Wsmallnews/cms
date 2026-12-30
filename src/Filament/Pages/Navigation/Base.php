<?php

namespace Wsmallnews\Cms\Filament\Pages\Navigation;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Schemas;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use UnitEnum;
use Wsmallnews\Cms\Enums\NavigationTypeStatus;
use Wsmallnews\Cms\Filament\Pages\Navigation\Schemas\NavigationForm;
use Wsmallnews\Cms\Filament\Pages\Navigation\Schemas\NavigationInfolist;
use Wsmallnews\Cms\Filament\Resources\NavigationTypes\Schemas\NavigationTypeForm;
use Wsmallnews\Cms\Models\NavigationType as NavigationTypeModel;
use Wsmallnews\Cms\Support\Utils;
use Wsmallnews\FilamentNestedset\Filament\Pages\NestedsetPage;
use Wsmallnews\Support\Filament\Actions\NestedsetActionAbilities;
use Wsmallnews\Support\Filament\Concerns\AuthorizesPanelActions;
use Wsmallnews\Support\Filament\Concerns\AuthorizesPanelPage;
use Wsmallnews\Support\Filament\Concerns\HasPanelScopedType;
use Wsmallnews\Support\Filament\Concerns\RequiresConfiguration;
use Wsmallnews\Support\Filament\Pages\PageConfiguration;

abstract class Base extends NestedsetPage
{
    use AuthorizesPanelActions;
    use AuthorizesPanelPage;
    use HasPanelScopedType;
    use RequiresConfiguration;

    public static function getPermissionGroup(): string
    {
        return 'navigation';
    }

    protected function getPanelActionAbility(Action $action): ?string
    {
        return NestedsetActionAbilities::resolve($action);
    }

    protected static ?string $configurationClass = PageConfiguration::class;

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    #[Locked]
    public ?NavigationTypeModel $navigationType = null;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedBars3BottomLeft;

    protected static string | BackedEnum | null $activeNavigationIcon = Heroicon::Bars3BottomLeft;

    protected static ?string $slug = 'navigations';

    protected static ?int $navigationSort = 1;

    /**
     * 是否可管理导航类型
     */
    protected static bool $canManage = false;

    protected string $view = 'sn-cms::filament.pages.navigation.navigation-page';

    public function mount(): void
    {
        $this->navigationType = $this->getNavigationType();

        static::$level = $this->navigationType?->level ?? null;

        // 可管理导航类型，填充表单数据
        if (static::getCanManage()) {
            $attributes = $this->navigationType ? $this->navigationType->attributesToArray() : [];
            $attributes['level'] = $attributes['level'] ?? static::getLevel();

            $this->form->fill($attributes);
        }
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getNestedsetActions()
    {
        return [
            $this->createAction(),
            $this->fixNestedsetAction(),
        ];
    }

    public static function getModel(): ?string
    {
        return Utils::getNavigationModel();
    }

    public static function getModelLabel(): string
    {
        return static::$modelLabel ?? __('sn-cms::cms.navigation_page.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return static::$pluralModelLabel ?? __('sn-cms::cms.navigation_page.plural_model_label');
    }

    public function getTitle(): string | Htmlable
    {
        return static::$title ?? __('sn-cms::cms.navigation_page.title');
    }

    public static function getNavigationLabel(): string
    {
        return static::$navigationLabel ?? static::$title ?? __('sn-cms::cms.navigation_page.navigation_label');
    }

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return static::$navigationGroup ?? __('sn-cms::cms.global_default.navigation_group');
    }

    public static function getCanManage(): bool
    {
        return static::$canManage;
    }

    public static function getLevel(): ?int
    {
        return static::$level;
    }

    public static function getEmptyLabel(): ?string
    {
        return static::$emptyLabel ?? __('sn-cms::cms.navigation_page.empty_label');
    }

    public static function getEmptyTipLabel(): ?string
    {
        return static::$emptyTipLabel ?? __('sn-cms::cms.navigation_page.empty_tip_label');
    }

    public function getNavigationType(): ?NavigationTypeModel
    {
        $navigationType = $this->resolvePanelType();

        // 不可管理模式，自动更新自定义设置的层级（仅在与库中值不同时写库）
        if ($navigationType && ! static::getCanManage() && (int) $navigationType->level !== (int) static::getLevel()) {
            $navigationType->level = static::getLevel();
            $navigationType->save();
        }

        return $navigationType;
    }

    protected function typeModel(): string
    {
        return Utils::getNavigationTypeModel();
    }

    protected function typeDefaults(): array
    {
        return [
            'name' => Str::title($this->getPartition()),
            'level' => static::getLevel(),
            'status' => NavigationTypeStatus::Normal,
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Schemas\Components\Form::make(function () {
                    $forms = NavigationTypeForm::forms();

                    return $forms;
                })
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Schemas\Components\Actions::make([
                            Action::make('save')
                                ->submit('save')
                                ->keyBindings(['mod+s'])
                                ->authorize(fn (): bool => $this->canPanelPermission('update')),
                        ]),
                    ]),
            ])
            ->record($this->navigationType)
            ->statePath('data');
    }

    public function save(): void
    {
        $this->authorizePanelPermission('update');

        $data = $this->form->getState();

        if (! $this->navigationType) {
            $this->navigationType = new (Utils::getNavigationTypeModel());
            $this->navigationType->fill($this->panelScopedAttributes());
        }

        $this->navigationType->fill($data);
        $this->navigationType->save();

        if ($this->navigationType->wasRecentlyCreated) {
            $this->form->record($this->navigationType)->saveRelationships();
        }

        static::$level = $this->navigationType->level ?? null;

        Notification::make()
            ->success()
            ->title(__('sn-cms::cms.navigation_page.save_success'))
            ->send();
    }

    protected function getRecordLabel(Model $record): HtmlString | string
    {
        return $record->name_label;
    }

    protected function nestedScoped(): array
    {
        return [
            'site' => $this->navigationType?->site,
            'partition' => $this->navigationType?->partition,
            'type_id' => $this->navigationType?->id,
        ];
    }

    /**
     * 首页节点必须是根节点（入口指向模块首页）：勾选「设为首页」时锁定父级选择（置灰，不清空视觉状态）。
     * is_home 本身 live，禁用状态随请求往返一并更新，单次重绘；复用包的 getParentSelect 扩展点，无需改包
     */
    protected function getParentSelect(): array | Field
    {
        return array_map(
            fn (Field $field): Field => $field->disabled(fn (Get $get): bool => (bool) $get('options.is_home')),
            Arr::wrap(parent::getParentSelect()),
        );
    }

    protected function createSchema(array $arguments): array
    {
        $arguments = array_merge($arguments, $this->nestedScoped());

        return $this->schema($arguments);
    }

    protected function editSchema(array $arguments): array
    {
        $arguments = array_merge($arguments, $this->nestedScoped());

        return $this->schema($arguments);
    }

    protected function schema(array $arguments): array
    {
        $arguments = array_merge($arguments, [
            'moduleId' => static::getModuleId(),
            'pagesPartition' => static::getRelatedPartition('pages'),
        ]);

        return NavigationForm::forms($arguments);
    }

    protected function infolistSchema(): array
    {
        return NavigationInfolist::infolist();
    }

    protected function getEloquentQuery($query)
    {
        return $query->with(['page']);
    }
}
