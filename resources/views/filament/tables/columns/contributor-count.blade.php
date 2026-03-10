<div class="fi-ta-text-item inline-flex w-full min-w-[120px] items-center justify-center gap-1.5 group/item">
    <span class="fi-ta-text-item-label group-hover/item:underline group-focus-visible/item:underline whitespace-normal text-sm leading-6 text-gray-950 dark:text-white underline">
        {{ $getRecord()->loadMissing('productContributors')->productContributors->count() }}
    </span>
    <svg style="--c-500:var(--primary-500);" class="fi-ta-text-item-icon h-5 w-5 text-custom-500"
         xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
         aria-hidden="true" data-slot="icon">
        <path stroke-linecap="round" stroke-linejoin="round"
              d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244"></path>
    </svg>
</div>
