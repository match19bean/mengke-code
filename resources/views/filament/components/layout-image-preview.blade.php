{{--@dump($getState())--}}
@if ($getState() && isset($getState()['layout_image']))
    <img src="{{ asset('storage/'. $getState()['layout_image']) }}" alt="Layout Preview" style="max-width: 100%; height: auto;">
@endif

{{--<div style="visibility: hidden" class="tiptap-tool rounded block p-0.5 outline-none ring-1 ring-transparent hover:ring-primary-500 focus:ring-primary-500 hover:bg-gray-500/20 focus:bg-gray-500/20"></div>--}}
