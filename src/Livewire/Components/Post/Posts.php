<?php

namespace Wsmallnews\Cms\Livewire\Components\Post;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\WithoutUrlPagination;
use Wsmallnews\Category\Livewire\Concerns\Categoryable;
use Wsmallnews\Cms\Contracts\PostFlagContract;
use Wsmallnews\Cms\Livewire\Components\Base;
use Wsmallnews\Cms\Support\Utils;
use Wsmallnews\Support\Livewire\Concerns\CanBeContained;
use Wsmallnews\Support\Livewire\Concerns\CanPagination;
use Wsmallnews\Support\Livewire\Concerns\HasCustomRoutes;

class Posts extends Base
{
    use CanBeContained;
    use CanPagination;
    use Categoryable;
    use HasCustomRoutes;
    use WithoutUrlPagination;

    /** Categories default to this component's partition; declare relatedPartition to move them. */
    protected function typePartition(): string
    {
        return $this->partitionOf('categories');
    }

    public int | array | null $categoryIds = [];

    #[Url(except: 0)]
    public int $categoryId = 0;

    public Collection $posts;

    #[Url(except: '')]
    public string $flag = '';

    #[Url(except: '')]
    public string $search = '';

    public string $categoryStyle = 'select';

    public function mount()
    {
        $this->posts = $this->posts ?? collect([]);
    }

    /**
     * 监听分类树叶子节点点击事件，筛选文章列表
     */
    #[On('sn-filament-nestedset-leaf-click')]
    public function onCategoryLeafClick(int $recordId): void
    {
        // 切换选中状态：再次点击同一分类则取消选中
        $this->categoryId = ($this->categoryId == $recordId) ? 0 : $recordId;
    }

    protected function getCurrents()
    {
        return $this->posts;
    }

    public function render()
    {
        // 根据 categoryStyle 类型读取特定的参数
        $categoryIds = $this->categoryStyle == 'select' ? Arr::wrap($this->categoryIds) : Arr::wrap($this->categoryId);

        // 分类类型不存在时短路，不发起分类查询
        $categories = collect([]);
        if (filled($categoryIds) && $this->hasType()) {
            $categories = $this->getScopedQuery()->normal()->whereIn('id', $categoryIds)->get();
        }

        // 获取传入的分类的 id 以及所有子分类的 id
        $allCategories = filled($categoryIds) ? $this->getCategoryIds($categories) : collect([]);

        // 查询图文
        $query = Utils::getPostModel()::siteContext($this->partition())->published()->with(['media', 'categories'])
            ->when($allCategories->isNotEmpty(), function ($query) use ($allCategories) {
                $query->categoryIds($allCategories);
            })
            ->when($this->flag, function ($query) {
                $query->hasFlag($this->flag);
            })
            ->when($this->search, function ($query) {
                $query->where(function ($query) {
                    $query->where('title', 'like', "%{$this->search}%");
                    $query->orWhere('description', 'like', "%{$this->search}%");
                });
            })
            ->when($this->flag != PostFlagContract::TOP, function ($query) {
                // 置顶文章优先（LIKE 写法兼容 MySQL/SQLite，JSON_CONTAINS 为 MySQL 专属函数）
                $query->orderByRaw('CASE WHEN flags LIKE \'%"' . PostFlagContract::TOP . '"%\' THEN 1 ELSE 0 END DESC');
            })
            ->orderBy('order_column', 'desc')
            ->orderBy('id', 'desc');

        $this->posts = $this->withPagination($query, $this->getFingerprint());

        return view($this->getThemeView('components.post.posts'), [
            'categories' => $categories,
            'paginatorLink' => $this->links,
        ]);
    }

    /**
     * 获取指定分类的所有下级分类的 id
     *
     * @param  int|array|null  $categoryIds
     * @return Collection
     */
    protected function getCategoryIds($categories)
    {
        $allCategories = collect([]);       // 要查询的分类，以及分类的所有子节点
        foreach ($categories as $category) {
            // 查询分类以及分类的所有子节点
            $currentIds = $category->descendants()->pluck('id');
            $allCategories = $allCategories->merge($currentIds);
        }
        $allCategories = $allCategories->merge($categories->pluck('id'));
        $allCategories = $allCategories->filter()->unique()->values();

        return $allCategories;
    }

    protected function getFingerprint(): string
    {
        return md5(serialize([
            'search' => $this->search,
            'flag' => $this->flag,
            'categoryIds' => json_encode($this->categoryIds),
            'categoryId' => $this->categoryId,
            'relatedPartition' => $this->relatedPartition,
            ...['site' => $this->siteKey(), 'partition' => $this->partition()],
        ]));
    }
}
