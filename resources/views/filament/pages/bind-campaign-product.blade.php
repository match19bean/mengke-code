<x-filament-panels::page>
    <div class="fi-ac gap-3 flex flex-wrap items-center justify-start">
        <a href="{{ $previousUrl }}"
           style="--c-400:var(--primary-400);--c-500:var(--primary-500);--c-600:var(--primary-600);"
           class="fi-btn relative grid-flow-col items-center justify-center font-semibold outline-none transition duration-75 focus-visible:ring-2 rounded-lg fi-color-custom fi-btn-color-primary fi-color-primary fi-size-md fi-btn-size-md gap-1.5 px-3 py-2 text-sm inline-grid shadow-sm bg-custom-600 text-white hover:bg-custom-500 focus-visible:ring-custom-500/50 dark:bg-custom-500 dark:hover:bg-custom-400 dark:focus-visible:ring-custom-400/50 fi-ac-action fi-ac-btn-action">
            <span class="fi-btn-label">返回</span>
        </a>
    </div>
    <h2 class="fi-header-heading text-xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-xl">
        已加入
    </h2>
    <livewire:many-to-many.bound :intermediateModel="$intermediateModel" :selectedModel="$selectedModel"
                                 :selectedPK="$selectedPK" :selectedId="$selectedId"
                                 :pageUrl="$pageUrl" :targetModelName="$targetModelName"
                                 :targetPK="$targetPK" :permission="$permission" :exportFileName="$exportFileName" />
    <h2 class="fi-header-heading text-xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-xl">
        未加入
    </h2>
    <livewire:many-to-many.unbound :intermediateModel="$intermediateModel" :selectedModel="$selectedModel"
                                   :selectedPK="$selectedPK" :selectedId="$selectedId"
                                   :pageUrl="$pageUrl" :selectedRelation="$selectedRelation"
                                   :targetModel="$targetModel" :targetModelName="$targetModelName"
                                   :targetPK="$targetPK" :targetRelation="$targetRelation" :permission="$permission" />
</x-filament-panels::page>