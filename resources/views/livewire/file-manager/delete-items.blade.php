<div x-cloak x-data="{ delete_items: false }"
     x-on:delete-items.window="delete_items = true"
     x-on:reset-all.window="delete_items = false"
>

    <x-file-manager-modal :modal="'delete_items'" type="danger">
        <x-slot name="title">
            <div class="flex flex-row text-danger-500 items-center">
                <x-ri-file-warning-line class="w-6 h-6 mr-2" />
                <span>{{ __('file-manager.delete_items') }}</span>
            </div>
        </x-slot>
        <div class="w-full flex flex-col justify-center items-center space-y-6">
            <x-ri-alert-fill class="w-28 h-28 text-warning-500" />
            <p class="text-black dark:text-gray-300">
                {{ __('file-manager.delete_items_warning') }}
            </p>

            <p class="text-black dark:text-gray-300 flex flex-row underline decoration-red-500 decoration-double underline-offset-4">

            {{ __('file-manager.delete_items_responsible_start') }}
                <span class="text-danger-500 font-bold">
                    {{ __('file-manager.delete_items_responsible_mid') }}
                </span>
                {{ __('file-manager.delete_items_responsible_end') }}
            </p>
        </div>
    </x-file-manager-modal>
</div>
