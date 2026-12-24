@php
    use Filament\Support\Icons\Heroicon;
@endphp

<x-dynamic-component :component="$this->getPageContainer()">
    <div class="sn-content">
        {{-- 首页内容 = is_home 节点绑定的 Page，实例注入内容组件（SEO 由 Index 声明站点级，组件让渡） --}}
        @if (filled($homePage))
            <livewire:sn-support::components.page.page
                :page-record="$homePage"
                :with-seo="false"
            />
        @else
            {{-- Standalone empty page: the empty component brings its own card skin. --}}
            <x-sn-support::empty
                :icon="Heroicon::OutlinedHome"
                :description="__('sn-cms::cms.frontend.home_empty')"
            />
        @endif
    </div>
</x-dynamic-component>
