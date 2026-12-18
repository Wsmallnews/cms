<?php

namespace Wsmallnews\Cms\Models;

use Filament\Facades\Filament;
use Filament\Support\Enums\IconSize;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HtmlString;
use Kalnoy\Nestedset\NodeTrait;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Wsmallnews\Cms\Enums\NavigationStatus as NavigationStatusEnum;
use Wsmallnews\Cms\Enums\NavigationType as NavigationTypeEnum;
use Wsmallnews\Support\Contracts\HasSnSubject;
use Wsmallnews\Support\Features\Site\SiteContext;
use Wsmallnews\Support\Models\Concerns\HasActivityLog;
use Wsmallnews\Support\Models\SupportModel;
use Wsmallnews\Support\Support\Utils as SupportUtils;

use function Filament\Support\generate_icon_html;

class Navigation extends SupportModel implements HasMedia, HasSnSubject
{
    use HasActivityLog;
    use InteractsWithMedia;
    use NodeTrait;

    protected $table = 'sn_navigations';

    protected $casts = [
        'type' => NavigationTypeEnum::class,
        'options' => 'array',
        'status' => NavigationStatusEnum::class,
    ];

    /**
     * 搜索字段（用于 morphFilter 关键词搜索）。
     */
    public static array $keywordSearchFields = ['name', 'description'];

    protected function getActivityIgnoreAttributes(): array
    {
        return ['_lft', '_rgt', 'updated_at'];
    }

    public function getScopeAttributes(): array
    {
        return ['site', 'partition', 'type_id', 'team_id'];
    }

    protected static function booted(): void
    {
        static::saving(function (Navigation $navigation) {
            if (! ($navigation->options['is_home'] ?? false)) {
                return;
            }

            // 首页节点强制为页面类型（表单勾选设为首页时自动切换，这里兜底保证数据一致）；
            // 首页内容经 page_id → Page 承载
            $navigation->type = NavigationTypeEnum::Page;

            // 首页标记互斥：退位节点清掉标记（is_home 已置 false，saving 钩子早退，不会递归）；
            // 互斥范围限定在同一导航类型（type_id）内——同 scope 的多棵导航树各自持有首页标记
            static::query()
                ->where('options->is_home', true)
                ->forSite($navigation->site, $navigation->partition)
                ->where('type_id', $navigation->type_id)
                ->when($navigation->exists, fn (Builder $query) => $query->whereKeyNot($navigation->getKey()))
                ->get()
                ->each(function (Navigation $oldHome) {
                    $oldHome->options = [...($oldHome->options ?? []), 'is_home' => false];
                    $oldHome->save();
                });
        });
    }

    public function getSnSubjectId(): int
    {
        return $this->id;
    }

    public function getSnSubjectTitle(): string | HtmlString | null
    {
        return $this->name;
    }

    public function getSnSubjectDescription(): string | HtmlString | null
    {
        return $this->description;
    }

    public function getSnSubjectCoverUrl(): string | HtmlString | null
    {
        return $this->getFirstMediaUrl('navigation_banner') ?: null;
    }

    protected function urlInfo(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value, array $attributes) {
                $options = $this->options ?? [];
                $url = null;

                if ($this->type == NavigationTypeEnum::Route && filled($options['route'] ?? null)) {
                    // 存完整路由名，渲染期直接按该名称解析；名称不存在时宁可不输出地址，
                    // 不回退到其他模块或全局同名路由（否则导航可能指向错误模块的页面）。
                    $params = [];       // 路由参数与 query 合并为一个数组，route 方法会自动区分路由参数，其他的参数 跟在地址栏后面
                    $hasRoutes = $options['_url_params']['has_routes'] ?? false;
                    $hasQueries = $options['_url_params']['has_queries'] ?? false;

                    $params = $hasRoutes ? array_merge($params, $options['_url_params']['routes'] ?? []) : [];
                    $params = $hasQueries ? array_merge($params, $options['_url_params']['queries'] ?? []) : $params;

                    $url = $this->routeUrl((string) $options['route'], $params);
                }

                if ($this->type == NavigationTypeEnum::Page) {
                    // 链接按渲染所在站点解析：导航树被多个模块的站点共用，模块专属的路由助手会拒绝其他模块的站点。
                    // 模块取当前请求的 frontend，panel 中取当前 panel 模块的 frontend；
                    // 没有精确模块（或该模块未声明 frontend）时，不生成地址，避免跨模块兜底。
                    $context = app(SiteContext::class);
                    $context->requireSite('route');

                    if ($options['is_home'] ?? false) {
                        $url = $context->route('index');
                    } elseif ($this->page?->slug) {
                        $url = $context->route('pages.show', [$this->page->slug]);
                    } else {
                        $url = null;
                    }
                }

                if ($this->type == NavigationTypeEnum::Url && isset($options['url'])) {
                    $url = $options['url'];
                }

                return [
                    'url' => $url,
                    'target' => isset($options['target']) && $options['target'] == '_blank' ? true : false,
                ];
            }
        );
    }

    /** Build a URL only when the exact route name is registered; otherwise no address. */
    private function routeUrl(string $name, mixed $parameters = []): ?string
    {
        return app('router')->has($name) ? sn_route($name, $parameters) : null;
    }

    /**
     * 第一个可用叶子的 url（hover 级联下父项的直达目标）
     *
     * 沿已加载的 children 向下找第一个可用（normal）子项，直到叶子；
     * 子项全部不可用时停留在当前节点（回退为自身 url，无链接则为 null）。
     * 整树已 toTree() 加载时递归无 N+1。
     */
    protected function firstLeafUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                $node = $this;
                while ($node->children->isNotEmpty()) {
                    $next = $node->children
                        ->filter(fn ($child) => $child->status === NavigationStatusEnum::Normal)
                        ->first();          // 跳过隐藏项，找第一个可用子项

                    if (! $next) {
                        break;
                    }

                    $node = $next;
                }

                return $node->url_info['url'] ?? null;
            }
        );
    }

    /**
     * 当前是否是激活状态
     */
    protected function isActive(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value, array $attributes) {
                $panel = Filament::getCurrentPanel();
                if ($panel) {       // 在 panel 面板中时不校验活动状态
                    return false;
                }

                $url = $this->url_info['url'] ?? null;

                if (blank($url) || $url === '#') {
                    return false;
                }

                // Url 类型可能指向站外：外域不激活；站内类型（Route/Page/Child）的地址
                // 是站点相对 path，host 不参与判断。query 一律不参与（带参访问仍激活）
                if ($this->type == NavigationTypeEnum::Url) {
                    $host = parse_url($url, PHP_URL_HOST);

                    if ($host !== null && $host !== request()->getHost()) {
                        return false;
                    }
                }

                $path = '/' . trim((string) (parse_url($url, PHP_URL_PATH) ?: '/'), '/');

                return $path === '/' . trim(request()->path(), '/');
            }
        );
    }

    /**
     * 当前导航以及子导航中是否存在 激活状态
     */
    protected function hasActive(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value, array $attributes) {
                if ($this->is_active) {
                    return true;
                }

                // 收集当前 model 所有已经加载的 children
                $allChildren = collect([]);
                if ($this->relationLoaded('children')) {
                    $allChildren = tree_to_flatten($this->children);
                }

                return $allChildren->contains('is_active', true);
            }
        );
    }

    /**
     * 导航名称（包含 icon）
     */
    protected function nameLabel(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value, array $attributes) {
                // 当前的导航是否活动，或者子导航中是否存在活动状态
                $hasActive = $this->has_active;
                $recordLabel = '<span class="flex items-center gap-2">';
                $icon_type = $this->options['icon_type'] ?? 'none';
                if ($icon_type == 'icon') {
                    if ($hasActive) {
                        $icon = $this->options['active_icon'] ?? ($this->options['icon'] ?? '');        // 优先取 活动图标
                    } else {
                        $icon = $this->options['icon'] ?? ($this->options['active_icon'] ?? '');        // 优先取非活动图标
                    }
                    $icon && $recordLabel .= generate_icon_html($icon, size: IconSize::Large)->toHtml();
                } elseif ($icon_type == 'image') {
                    if ($hasActive) {
                        $image = $this->options['active_icon_src'] ?? ($this->options['icon_src'] ?? '');    // 优先取 活动图标
                    } else {
                        $image = $this->options['icon_src'] ?? ($this->options['active_icon_src'] ?? '');   // 优先取非活动图标
                    }
                    $image && $recordLabel .= '<img src="' . files_url($image) . '" class="size-6" />';
                }

                $recordLabel .= $attributes['name'];

                // 后台树列表标记首页节点（前台导航不展示；name_label 前后台共用，按面板语境门控）
                if (is_in_panel() && ($this->options['is_home'] ?? false)) {
                    $recordLabel .= '<span class="ml-1 inline-flex items-center rounded-md bg-primary-100 px-1.5 py-0.5 text-xs font-medium text-primary-700 dark:bg-primary-500/10 dark:text-primary-400">' . __('sn-cms::cms.navigation_form.home_badge') . '</span>';
                }

                $recordLabel .= '</span>';

                return new HtmlString($recordLabel);
            },
        );
    }

    public function scopeNormal($query)
    {
        return $query->where('status', NavigationStatusEnum::Normal);
    }

    public function scopeHidden($query)
    {
        return $query->where('status', NavigationStatusEnum::Hidden);
    }

    /**
     * 页面节点引用的 Page 实体（urlInfo / 前台渲染按需预加载）
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(SupportUtils::getPageModel());
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(SupportUtils::getTenantModel());
    }
}
