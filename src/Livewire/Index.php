<?php

namespace Wsmallnews\Cms\Livewire;

use Wsmallnews\Cms\Livewire\Concerns\Navigationable;
use Wsmallnews\Support\Facades\Seo;
use Wsmallnews\Support\Models\Page;
use Wsmallnews\Support\Support\Utils as SupportUtils;

class Index extends Base
{
    use Navigationable;

    public function render()
    {
        // 首页不声明页面标题（渲染时仅输出站点名），声明 WebSite 结构化数据
        Seo::website();

        return view($this->getThemeView('index'), [
            'homePage' => $this->getHomePage(),
        ])->layout($this->getLayout());
    }

    /**
     * 首页解析链：is_home 导航节点 → page_id → Page（内容双通道在 Page 侧：编排或自有内容）
     *
     * 导航实体先经 Navigationable 解析当前站点与分区下的导航类型（默认取 id 最小的一条），
     * 查询固定在同一个 type_id 内；链路任一环缺失返回 null，首页回退空状态提示
     */
    protected function getHomePage(): ?Page
    {
        $home = $this->getScopedQuery()
            ?->normal()
            ->where('options->is_home', true)
            ->first();

        if (blank($home?->page_id)) {
            return null;
        }

        return SupportUtils::getPageModel()::query()
            ->published()
            ->siteContext()
            ->with('content')
            ->find($home->page_id);
    }
}
