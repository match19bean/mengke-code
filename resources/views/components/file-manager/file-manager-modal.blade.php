@props(['modal', 'type' => null])

<div x-dialog x-model="{{ $modal }}" style="display: none" class="fixed inset-0 overflow-y-auto z-10"
     x-data="{
       countdown: 5,
       isDisabled: true,
       intervalId: null,
       timeoutId: null,

       initCountdown() {
         this.stopCountdown(); // 先清除舊的計時器
         this.countdown = 5;
         this.isDisabled = true;

         // 設置倒數計時器
         this.intervalId = setInterval(() => {
           if (this.countdown > 0) {
             this.countdown--;
           }
         }, 1000);

         // 設置 10 秒後解除禁用狀態
         this.timeoutId = setTimeout(() => {
           this.isDisabled = false; // 解除禁用按鈕
           this.countdown = 0;
           this.clearIntervals(); // 只清除計時器，但不重置 isDisabled
         }, 5000);
       },

       stopCountdown() {
         this.clearIntervals();
         this.countdown = 5;
         this.isDisabled = true;
       },

       clearIntervals() {
         if (this.intervalId) {
           clearInterval(this.intervalId);
           this.intervalId = null;
         }
         if (this.timeoutId) {
           clearTimeout(this.timeoutId);
           this.timeoutId = null;
         }
       }
     }"
     x-init="$watch('{{ $modal }}', (value) => {
       if (value) initCountdown();
       else stopCountdown();
     })"
>


    <div x-dialog:overlay x-transition.opacity
         class="fixed inset-0 bg-gray-300/50"></div>

    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div x-dialog:panel x-transition
             class="relative max-w-xl w-full bg-white rounded-xl shadow-lg overflow-y-auto dark:bg-gray-800">
            <div class="absolute top-0 end-0 pt-4 pe-4">
                <button type="button" @click="$dialog.close()"
                        class="bg-gray-50 rounded-lg p-2 text-gray-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 dark:bg-gray-700 dark:text-gray-200">
                    <span class="sr-only">{{ __('file-manager.actions.close_modal') }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd"
                              d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                              clip-rule="evenodd" />
                    </svg>
                </button>
            </div>

            <div class="p-4">
                <h2 class="text-xl font-bold text-black dark:text-gray-300">{{ $title }}</h2>

                <div class="py-8 text-black dark:text-gray-300">
                    {{ $slot }}
                </div>
            </div>
            @if($type == 'danger')
                <div class="p-3 flex justify-end gap-x-2"
                     style="background: linear-gradient(
                          -45deg,
                          #ffcc00 0%,
                          #ffcc00 25%,
                          #000000 25%,
                          #000000 50%,
                          #ffcc00 50%,
                          #ffcc00 75%,
                          #000000 75%,
                          #000000 100%
                        );
                        background-size: 100px 100px; /* 減小條紋尺寸，適配高度 */
                        background-position: center;
                        width: 100%;
                        height: 75px;
                        border-bottom-left-radius: 10px;
                        border-bottom-right-radius: 10px;
                      ">
                    <div class="w-full p-2 bg-gray-200/90 rounded flex justify-end space-x-3">
                        <x-file-manager.buttons.secondary type="button" x-on:click="$dialog.close()">
                            {{ __('file-manager.actions.cancel') }}
                        </x-file-manager.buttons.secondary>
                        <x-file-manager.buttons.danger
                                type="button"
                                wire:click="delete"
                                wire:target="delete"
                                wire:loading.attr="disabled"
                                wire:loading.class="cursor-progress opacity-50"
                                x-bind:disabled="isDisabled"
                                x-bind:class="{ 'cursor-not-allowed opacity-50': isDisabled }"
                                x-text="isDisabled ? `{{ __('file-manager.actions.delete') }} (${countdown}s)` : `{{ __('file-manager.actions.delete') }}`"
                        >
                            {{ __('file-manager.actions.delete') }}
                        </x-file-manager.buttons.danger>
                    </div>
                </div>
            @else
                <div class="p-4 flex justify-end gap-x-2 bg-gray-50 dark:bg-gray-900">
                    <x-file-manager.buttons.secondary type="button" x-on:click="$dialog.close()">
                        {{ __('file-manager.actions.cancel') }}
                    </x-file-manager.buttons.secondary>

                    {{ $action }}
                </div>
            @endif
        </div>
    </div>
</div>
