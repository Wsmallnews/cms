@php
    use Filament\Support\Icons\Heroicon;
    use Wsmallnews\Cms\Support\Utils;
    use function Filament\Support\generate_href_html;

    $flagEnum = Utils::getFlagEnum();

    $view = $this->getThemeView('components.category.categories');
    $recordView = $this->getBladeThemeView('components.category.category-record');
@endphp

{{-- 自含容器：响应类在根元素上，容器查询看祖先，故外包一层 @container（跨模块复用时无需外部提供容器上下文）。
    组件自带侧栏分栏用容器断点（组件可能被编排进窄槽）：容器 @5xl(1024px) 起并排 1:3，@6xl 起内容 4 格；容器不足时上下堆叠（分类树在上） --}}
<div class="w-full @container">
    <div class="w-full flex flex-col @5xl:grid @5xl:grid-cols-4 @6xl:grid-cols-5 sn-gap relative">
        <x-sn-support::loading.overlay />

        @if ($categoryStyle == 'tree')
            <div class="w-full min-w-0">
                {{-- 分类树区块：亮色白底 / 暗色深底（编排槽内去卡片外观） --}}
                <div @class(['w-full', 'sn-container p-2' => $contained])>
                    <livewire:sn-category::components.categories
                        :scope-suffix="$this->relatedPartition['categories'] ?? null"
                        :use-url="false"
                        :active-category-id="$categoryId"
                        :view="$view"
                        :record-view="$recordView"
                        :key="'sn-category::components.categories-' . $this->partitionOf('categories')" />
                </div>
            </div>
        @endif

        {{-- 无分类树时内容列占满整行，避免 grid 留空轨道 --}}
        <div @class([
            'w-full flex flex-col sn-gap min-w-0',
            '@5xl:col-span-3 @6xl:col-span-4' => $categoryStyle == 'tree',
            '@5xl:col-span-4 @6xl:col-span-5' => $categoryStyle != 'tree',
        ])>
            @if ($categoryStyle == 'select' && $categories->isNotEmpty())
                <div class="flex flex-wrap gap-4">
                    @foreach ($categories as $category)
                        <span class="sn-badge sn-badge-lg sn-badge-solid-primary">{{ $category->name_label }}</span>
                    @endforeach
                </div>
            @endif

            {{-- 右侧整体一个区块：头部（标签左 + 搜索右）+ 分割线 + 文章列表（编排槽内去卡片外观） --}}
            <div @class(['w-full', 'sn-container overflow-hidden' => $contained])>

                <div class="sn-list-header">
                    {{-- 剥掉 fi-tabs 自带的容器外观（白底/边框/阴影/内边距/居中 margin），只保留 tab 悬停与激活态 --}}
                    <x-filament::tabs label="flags" class="min-w-0 mx-0! bg-transparent! shadow-none! ring-0! rounded-none! p-0!">
                        <x-filament::tabs.item
                            wire:click="$set('flag', '')"
                            :active="blank($flag)"
                            class="sn-tabs-item-vivid"
                            style="{{ sn_badge_color('primary', 'solid', asVariables: true)['style'] }}"
                        >
                            {{ __('sn-cms::cms.frontend.all') }}
                        </x-filament::tabs.item>
                        @foreach ($flagEnum::cases() as $flagCase)
                            @php
                                // 选中态：flag 色实底 + 对比文字（醒目，同 ToggleButtons 选中效果）
                                $tabStyle = sn_badge_color($flagCase->getColor(), 'solid', asVariables: true)['style'];
                            @endphp
                            <x-filament::tabs.item
                                wire:click="$set('flag', '{{ $flagCase->value }}')"
                                :active="$flagCase->value == $flag"
                                :icon="$flagCase->getIcon()"
                                class="sn-tabs-item-vivid"
                                style="{{ $tabStyle }}"
                            >
                                {{ $flagCase->getLabel() }}
                            </x-filament::tabs.item>
                        @endforeach
                    </x-filament::tabs>

                    <x-filament::input.wrapper
                        class="w-full @2xl:w-72"
                        inline-prefix
                        :prefix-icon="Heroicon::MagnifyingGlass"
                    >
                        <label for="post-search" class="sr-only">{{ __('sn-cms::cms.frontend.search') }}</label>
                        <x-filament::input
                            id="post-search"
                            type="search"
                            placeholder="{{ __('sn-cms::cms.frontend.search_placeholder') }}"
                            wire:model.live.debounce.250ms="search"
                        />
                    </x-filament::input.wrapper>
                </div>

                {{-- 文章列表：无独立卡片，行间分割线；分页控件由 x-sn-support::pagination 渲染 --}}
                <x-sn-support::pagination :pagination="$pagination">
                    <div class="w-full flex flex-col divide-y divide-gray-100 dark:divide-gray-800/70">
                        @foreach ($posts as $post)
                            {{-- 行高写死；图片区 4:3 横版满行高，cover 居中裁剪；sm 起行高加大，容纳 flag 徽章行 --}}
                            <a
                                wire:key="sn-post-{{ $post->id }}"
                                {{ generate_href_html($this->routeUrl('detail', $post)) }}
                                class="sn-link sn-padded group flex flex-row gap-4 h-36 @2xl:h-40 overflow-hidden"
                            >
                                <div class="h-full sn-aspect-landscape max-w-[45%] shrink-0 rounded-md overflow-hidden bg-gray-100 dark:bg-gray-800">
                                    @if ($post->getFirstMediaUrl('post_image'))
                                        <img class="sn-motion-scale w-full h-full object-cover" src="{{ $post->getFirstMediaUrl('post_image') }}" alt="{{ $post->title }}" loading="lazy" />
                                    @else
                                        <div class="sn-image-placeholder sn-motion-scale">
                                            <x-filament::icon :icon="Heroicon::OutlinedPhoto" class="w-10 h-10" aria-hidden="true" />
                                        </div>
                                    @endif
                                </div>

                                <div class="flex flex-col grow min-w-0 gap-1 @2xl:gap-1.5">
                                    {{-- 顶行：分类标签（左）+ flag 标识（右）--}}
                                    @if ($post->categories->isNotEmpty() || filled($post->flags))
                                        <div class="flex items-start justify-between gap-2">
                                            @if ($post->categories->isNotEmpty())
                                                <div class="flex flex-wrap gap-1.5 min-w-0">
                                                    @foreach ($post->categories as $category)
                                                        <span class="sn-badge sn-badge-primary">{{ $category->name }}</span>
                                                    @endforeach
                                                </div>
                                            @endif

                                            @if (filled($post->flags))
                                                {{-- 最多展示 2 个 flag，避免窄屏换行撑高行 --}}
                                                <div class="flex flex-wrap justify-end gap-1.5 shrink-0 ml-auto">
                                                    @foreach (array_slice($post->flags ?? [], 0, 2) as $flagType)
                                                        @php
                                                            $flagCase = $flagEnum::tryFrom($flagType);
                                                        @endphp
                                                        @continue(blank($flagCase))
                                                        @php
                                                            $badge = sn_badge_color($flagCase->getColor());
                                                        @endphp
                                                        <span class="sn-badge {{ $badge['class'] }}" style="{{ $badge['style'] }}">
                                                            @if (filled($flagCase->getIcon()))
                                                                <x-filament::icon :icon="$flagCase->getIcon()" class="w-3.5 h-3.5" aria-hidden="true" />
                                                            @endif
                                                            {{ $flagCase->getLabel() }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endif

                                    <div class="sn-h3-text sn-hover line-clamp-1 transition duration-300">
                                        {{ $post->title }}
                                    </div>

                                    <div class="sn-descript-text line-clamp-2">
                                        {{ $post->description }}
                                    </div>

                                    {{-- 底行：日期，贴底对齐 --}}
                                    <div class="sn-tip-text mt-auto">
                                        {{ $post->updated_at->format('Y-m-d') }}
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    {{-- Empty state goes in the pagination `empty` slot: the list is already inside the card, so the empty component brings no card skin. --}}
                    <x-slot:empty>
                        <x-sn-support::empty
                            :icon="Heroicon::OutlinedNewspaper"
                            icon-color="gray"
                            icon-size="md"
                            :description="__('sn-cms::cms.frontend.no_posts')"
                            :contained="false"
                        />
                    </x-slot:empty>
                </x-sn-support::pagination>
            </div>
        </div>
    </div>
</div>
