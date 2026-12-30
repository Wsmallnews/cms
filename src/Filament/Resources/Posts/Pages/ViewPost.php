<?php

namespace Wsmallnews\Cms\Filament\Resources\Posts\Pages;

use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Wsmallnews\Cms\Filament\Resources\Posts\PostResource;
use Wsmallnews\Cms\Support\FrontendUtils;
use Wsmallnews\Comment\Filament\Pages\Comment\Widgets\Comment as CommentWidget;
use Wsmallnews\Preference\Filament\Pages\Preference\Widgets\Views as ViewsWidget;
use Wsmallnews\Support\Enums\ContentType;
use Wsmallnews\Support\Filament\Resources\Concerns\Pages\ForwardsResourceDataSpace;
use Wsmallnews\Support\Filament\Resources\ScheduledTasks\Widgets\ScheduledTasks as ScheduledTasksWidget;

class ViewPost extends ViewRecord
{
    use ForwardsResourceDataSpace;

    protected static string $resource = PostResource::class;

    protected string $view = 'sn-cms::filament.resources.posts.pages.view-post';

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }

    protected function getFooterWidgets(): array
    {
        $dataSpace = static::getDataSpace();
        $widgets = [];

        if (FrontendUtils::getCommentConfig('post', 'enabled', false)) {
            $widgets[] = CommentWidget::make([
                'site' => $dataSpace['site'],
                'moduleId' => static::getModuleId(),
                'partition' => $dataSpace['partition'],
                'canAddComment' => FrontendUtils::getCommentConfig('post', 'can_add_comment', false),
                'contentType' => FrontendUtils::getCommentConfig('post', 'content_type', ContentType::Textarea),
                'commentStatus' => FrontendUtils::getCommentConfig('post', 'comment_status'),
            ]);
        }

        $widgets[] = ViewsWidget::make([
            'site' => $dataSpace['site'],
            'moduleId' => static::getModuleId(),
            'partition' => $dataSpace['partition'],
            'widgetType' => 'preferenceable',
        ]);

        $widgets[] = ScheduledTasksWidget::make([
            'site' => $dataSpace['site'],
            'moduleId' => static::getModuleId(),
            'partition' => $dataSpace['partition'],
        ]);

        return $widgets;
    }
}
