@php
    use Filament\Support\Icons\Heroicon;

    $nestedset = $this->getNestedset();
    $style = 'simple';
@endphp

<ul
    @class([
        'w-full flex flex-col',
        'sn-primary-bg divide-y divide-primary-400' => $style === 'vivid',
        'space-y-1 mt-1' => $style === 'simple',
    ])
    role="menu"
>
    @forelse($nestedset as $treeKey => $record)
        <x-dynamic-component 
            @class([
                'w-full',
            ]) 
            :component="$this->getRecordView()" 
            key="nestedset-record-component-{{ $record->getKey() }}" 
            :record="$record" 
            :first="$loop->first" 
            :last="$loop->last" 
            :style="$style" 
            :current-level="1" 
        />
    @empty
        {{-- Empty state sits inside the category card: no card skin, compact layout. --}}
        <li class="w-full">
            <x-sn-support::empty
                :icon="Heroicon::OutlinedSquares2x2"
                icon-color="gray"
                icon-size="sm"
                :compact="true"
                :heading="$this->getEmptyLabel() ?: __('sn-filament-nestedset::nestedset.nestedset.empty_label')"
                :contained="false"
            />
        </li>
    @endforelse
</ul>
