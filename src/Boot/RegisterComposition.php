<?php

namespace Wsmallnews\Cms\Boot;

use CodeWithDennis\FilamentSelectTree\SelectTree;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Illuminate\Database\Eloquent\Builder;
use Wsmallnews\Category\Support\Utils as CategoryUtils;
use Wsmallnews\Cms\CmsPlugin;
use Wsmallnews\Cms\Livewire\Components\Post\IndexPosts;
use Wsmallnews\Cms\Livewire\Components\Post\Post;
use Wsmallnews\Cms\Livewire\Components\Post\Posts;
use Wsmallnews\Cms\Livewire\Components\Post\RelatedPosts;
use Wsmallnews\Cms\Support\Utils;
use Wsmallnews\Support\Facades\CompositionRegistry as CompositionRegistryFacade;
use Wsmallnews\Support\Features\Composition\CompositionRenderer;
use Wsmallnews\Support\Features\Site\Site;

/**
 * Composable content types the module exposes to the composition editor.
 *
 * Each type is one use of a public component, registered with its partition
 * suffixes fixed at registration: the operator picks a labelled type and never
 * types a suffix. The renderer hands those suffixes to the component and to the
 * type's own form/provider, which resolve them against the site rendering the
 * composition — so a type can never reach outside that site's base scope.
 *
 * A component with several uses is registered once per use: the `*Type()`
 * factories return a complete definition for a given set of suffixes, so a
 * host (or the module itself) registers another use with a new type key, a
 * telling label and its partitions, reusing the same form and provider.
 *
 * Standard signatures — every factory takes `(?string $partition, array
 * $relatedPartition)`, every `forms` closure receives
 * `($fields, Site $site, ?string $partition, array $relatedPartition)`
 * and every `provides` closure `($extras, Site $site, ?string $partition,
 * array $relatedPartition)`. The renderer injects the suffixes from the type
 * definition, so the closures never capture them.
 */
final class RegisterComposition
{
    public function register(): void
    {
        // key = 模块标识插件 id，与站点 scope 无关——同一套类型服务所有站点，分区在渲染期按站点解析
        CompositionRegistryFacade::registers(app(CmsPlugin::class)->getId(), [
            self::postsType('posts', __('sn-cms::cms.content_type.posts')),
            self::indexPostsType('index-posts', __('sn-cms::cms.content_type.index_posts')),
            self::postDetailType('post-detail', __('sn-cms::cms.content_type.post_detail')),
            self::relatedPostsType('related-posts', __('sn-cms::cms.content_type.related_posts')),
        ]);
    }

    /**
     * 文章列表。`$partition` 限定文章所在分区，`$relatedPartition` 声明各关联资源的分区
     * （分类树读 `categories` 键，未声明 = 站点 base）。
     *
     * @param  array<string, string|null>  $relatedPartition
     * @return array<string, mixed>
     */
    public static function postsType(string $type, string $label, ?string $partition = null, array $relatedPartition = []): array
    {
        return [
            'type' => $type,
            'label' => $label,
            'partition' => $partition,
            'relatedPartition' => $relatedPartition,
            // 字段平铺：外层 extras Fieldset 已统一单列（编排槽位有宽窄，编排表单不要再嵌自带列数的布局组件）
            'forms' => fn (array $fields, Site $site, ?string $partition, array $relatedPartition) => self::postsForm($fields, $site, $partition, $relatedPartition),
            'components' => [
                // 链接由调用处给：公共组件不猜站点路由名
                Posts::class => [
                    'customRoutes' => ['detail' => 'posts.show'],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, string|null>  $relatedPartition
     * @return array<string, mixed>
     */
    public static function indexPostsType(string $type, string $label, ?string $partition = null, array $relatedPartition = []): array
    {
        return [
            'type' => $type,
            'label' => $label,
            'partition' => $partition,
            'relatedPartition' => $relatedPartition,
            'forms' => fn (array $fields, Site $site, ?string $partition, array $relatedPartition) => [],
            'components' => [
                IndexPosts::class => [
                    'customRoutes' => ['detail' => 'posts.show'],
                ],
            ],
        ];
    }

    /**
     * 文章详情，同时是上下文提供者：选定的文章并入行上下文袋，供同行后续组件
     * （如相关推荐）消费。`$partition` 限定文章所在分区（null = 站点 base）。
     *
     * @param  array<string, string|null>  $relatedPartition
     * @return array<string, mixed>
     */
    public static function postDetailType(string $type, string $label, ?string $partition = null, array $relatedPartition = []): array
    {
        return [
            'type' => $type,
            'label' => $label,
            'partition' => $partition,
            'relatedPartition' => $relatedPartition,
            'forms' => fn (array $fields, Site $site, ?string $partition, array $relatedPartition) => self::postDetailForm($fields, $site, $partition, $relatedPartition),
            'components' => [
                Post::class,
            ],
            // 只接受本类型分区内的文章：手工 POST / 导入的跨 scope id 不注入
            'provides' => self::postDetailProvides(),
        ];
    }

    /**
     * 相关文章推荐，是上下文消费者：未显式配置分类时自动注入同行文章组件提供的 post。
     * `$partition` 限定推荐文章所在分区，`$relatedPartition` 声明分类树分区（`categories` 键）。
     *
     * @param  array<string, string|null>  $relatedPartition
     * @return array<string, mixed>
     */
    public static function relatedPostsType(string $type, string $label, ?string $partition = null, array $relatedPartition = []): array
    {
        return [
            'type' => $type,
            'label' => $label,
            'partition' => $partition,
            'relatedPartition' => $relatedPartition,
            'forms' => fn (array $fields, Site $site, ?string $partition, array $relatedPartition) => self::relatedPostsForm($fields, $site, $partition, $relatedPartition),
            'consumes' => ['post'],
            'components' => [
                RelatedPosts::class => [
                    'customRoutes' => ['detail' => 'posts.show'],
                ],
            ],
        ];
    }

    /**
     * 文章列表表单：分类选项取自本类型声明的 categories 分区（未声明 = 站点 base）。
     *
     * @param  array<string, string|null>  $relatedPartition
     */
    private static function postsForm(array $fields, Site $site, ?string $partition, array $relatedPartition): array
    {
        return [
            // 多选分类
            ToggleButtons::make('categoryStyle')->label(__('sn-cms::cms.post_form.category_style'))
                ->default('select')
                ->options([
                    'select' => __('sn-cms::cms.post_form.category_style_select'),
                    'tree' => __('sn-cms::cms.post_form.category_style_tree'),
                ])
                ->colors([
                    'select' => 'warning',
                    'tree' => 'info',
                ])
                ->inline()
                ->grouped()
                ->helperText(__('sn-cms::cms.post_form.category_style_helper')),
            SelectTree::make('categoryIds')->label(__('sn-cms::cms.post_form.categories'))
                ->query(query: fn () => self::categoryTreeQuery($site, $relatedPartition), titleAttribute: 'name', parentAttribute: 'parent_id')
                ->searchable()
                ->multiple()
                ->enableBranchNode()
                ->withCount()
                ->placeholder(__('sn-cms::cms.post_form.categories_placeholder'))
                ->emptyLabel(__('sn-cms::cms.post_form.categories_empty'))
                ->treeKey('postCategories')
                ->visibleJs(<<<'JS'
                    $get('categoryStyle') == 'select'
                JS),
        ];
    }

    /**
     * 文章详情表单：可选文章限定在本类型自身的数据空间内。
     *
     * @param  array<string, string|null>  $relatedPartition
     */
    private static function postDetailForm(array $fields, Site $site, ?string $partition, array $relatedPartition): array
    {
        $partition = CompositionRenderer::partitionOf($partition);
        $model = Utils::getPostModel();

        return [
            Select::make('id')->label(__('sn-cms::cms.post_form.select_post'))
                ->options($model::published()->forSite($site->key, $partition)->limit(30)->pluck('title', 'id'))
                // A post may leave the published set after being bound: keep its label readable.
                ->getOptionLabelUsing(fn ($value): ?string => $model::query()->withTrashed()->whereKey($value)->forSite($site->key)->value('title'))
                ->getSearchResultsUsing(fn (string $search): array => $model::published()->forSite($site->key, $partition)->where('title', 'like', "%{$search}%")->limit(30)->pluck('title', 'id')->toArray())
                ->placeholder(__('sn-cms::cms.post_form.select_post_placeholder'))
                ->searchable()
                ->preload()
                ->required(),
        ];
    }

    /**
     * 上下文提供者：在本类型自身的数据空间里查文章，而不是编排记录所在的分区——
     * 分区详情组件即使被放进 base 编排，查的仍是它声明的那个分区。
     * 文章不属于该分区时返回空数组：静默失败，不拖垮整页。
     *
     * @param  array<string, string|null>  $relatedPartition
     */
    private static function postDetailProvides(): \Closure
    {
        return function (array $extras, Site $site, ?string $partition, array $relatedPartition): array {
            if (blank($extras['id'] ?? null)) {
                return [];
            }

            $post = Utils::getPostModel()::query()
                ->forSite($site->key, CompositionRenderer::partitionOf($partition))
                ->find($extras['id']);

            return $post ? ['post' => $post] : [];
        };
    }

    /**
     * @param  array<string, string|null>  $relatedPartition
     */
    private static function relatedPostsForm(array $fields, Site $site, ?string $partition, array $relatedPartition): array
    {
        return [
            SelectTree::make('categoryIds')->label(__('sn-cms::cms.post_form.categories'))
                ->query(query: fn () => self::categoryTreeQuery($site, $relatedPartition), titleAttribute: 'name', parentAttribute: 'parent_id')
                ->searchable()
                ->multiple()
                ->enableBranchNode()
                ->withCount()
                ->placeholder(__('sn-cms::cms.post_form.categories_placeholder'))
                ->emptyLabel(__('sn-cms::cms.post_form.categories_empty'))
                ->treeKey('relatedPostCategories')
                ->helperText(__('sn-cms::cms.content_type.related_posts_category_helper')),
            Select::make('limit')->label(__('sn-cms::cms.content_type.related_posts_limit'))
                ->options(array_combine(range(3, 12), range(3, 12)))
                ->default(6),
        ];
    }

    /**
     * 分类树查询：取本类型 relatedPartition['categories'] 声明的分区（未声明回落站点 base）。
     *
     * @param  array<string, string|null>  $relatedPartition
     */
    private static function categoryTreeQuery(Site $site, array $relatedPartition): Builder
    {
        return CategoryUtils::getCategoryModel()::query()->forSite(
            $site->key,
            CompositionRenderer::partitionOf($relatedPartition['categories'] ?? null),
        );
    }
}
