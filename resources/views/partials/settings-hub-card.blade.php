@php
    use Contensio\Watermark\Support\WatermarkConfig;
    try { $wmOn = (bool) WatermarkConfig::get('enabled', false); } catch (\Throwable) { $wmOn = null; }
@endphp
<a href="{{ route('contensio-watermark.settings') }}"
   class="block bg-white border border-gray-200 rounded-xl p-5 hover:border-ember-400 hover:shadow-sm transition-all group">
    <div class="flex items-start justify-between gap-3">
        <div class="w-10 h-10 rounded-lg bg-ember-500/10 text-ember-600 flex items-center justify-center text-xl shrink-0">
            <i class="bi bi-droplet-half"></i>
        </div>
        @if($wmOn === true)
        <span class="text-xs font-semibold text-green-700 bg-green-50 border border-green-200 px-2 py-0.5 rounded-full">On</span>
        @elseif($wmOn === false)
        <span class="text-xs font-semibold text-gray-500 bg-gray-100 border border-gray-200 px-2 py-0.5 rounded-full">Off</span>
        @endif
    </div>
    <p class="mt-3 font-semibold text-gray-900 group-hover:text-ember-600 transition-colors">
        {{ __('contensio-watermark::contensio-watermark.plugin_name') }}
    </p>
    <p class="mt-0.5 text-sm text-gray-500">
        {{ __('contensio-watermark::contensio-watermark.card.tagline') }}
    </p>
</a>
