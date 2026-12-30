<?php

namespace Wsmallnews\Cms\Filament\Pages\Navigation\Widgets;

use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Reactive;
use Wsmallnews\Cms\Filament\Pages\Navigation\Schemas\NavigationForm;
use Wsmallnews\Cms\Filament\Pages\Navigation\Schemas\NavigationInfolist;
use Wsmallnews\Cms\Models\NavigationType as NavigationTypeModel;
use Wsmallnews\Cms\Support\Utils;
use Wsmallnews\FilamentNestedset\Filament\Pages\Widgets\Nestedset;
use Wsmallnews\Support\Filament\Actions\NestedsetActionAbilities;
use Wsmallnews\Support\Filament\Concerns\AuthorizesPanelActions;
use Wsmallnews\Support\Filament\Concerns\AuthorizesPanelWidget;
use Wsmallnews\Support\Filament\Widgets\Concerns\ResolvesWidgetConfiguration;

class Navigation extends Nestedset
{
    use AuthorizesPanelActions;
    use AuthorizesPanelWidget;
    use ResolvesWidgetConfiguration;

    // Reactive: synced from the parent page, so it cannot be #[Locked] (the
    // reactive update path triggers the update hook). Tenant isolation comes
    // from the record's type_id.
    #[Reactive]
    public ?NavigationTypeModel $record = null;

    protected function getPanelActionAbility(Action $action): ?string
    {
        return NestedsetActionAbilities::resolve($action);
    }

    public function mount(?NavigationTypeModel $record = null): void
    {
        static::$level = $record?->level;
    }

    public function boot(): void
    {
        static::$level = $this->record?->level;
    }

    public static function getModel(): ?string
    {
        return Utils::getNavigationModel();
    }

    public static function getModelLabel(): string
    {
        return static::$modelLabel ?? __('sn-cms::cms.navigation_page.model_label');
    }

    public function getRecordLabel(Model $record): HtmlString | string
    {
        return $record->name_label;
    }

    public function nestedScoped(): array
    {
        return [
            'site' => $this->record?->site,
            'partition' => $this->record?->partition,
            'type_id' => $this->record?->id,
        ];
    }

    public function schema(array $arguments): array
    {
        $arguments = array_merge($arguments, $this->nestedScoped(), [
            ...$this->getDataSpace(),
            'moduleId' => $this->getModuleId(),
            'pagesPartition' => $this->getRelatedPartition('pages'),
        ]);

        return NavigationForm::forms($arguments);
    }

    public function infolistSchema(): array
    {
        return NavigationInfolist::infolist();
    }

    public function getEloquentQuery($query)
    {
        return $query->with(['page']);
    }
}
