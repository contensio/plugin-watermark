@extends('contensio::admin.layout')

@section('title', __('contensio-watermark::contensio-watermark.admin.title'))

@section('content')
@php $t = 'contensio-watermark::contensio-watermark'; @endphp
<div class="p-6 max-w-5xl">

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">{{ __($t . '.admin.title') }}</h1>
        <p class="mt-1 text-gray-500">{{ __($t . '.admin.subtitle') }}</p>
    </div>

    @if(! $gdOk)
    <div class="mb-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-red-800 text-sm">
        <i class="bi bi-exclamation-triangle"></i> {{ __($t . '.gd_missing') }}
    </div>
    @endif

    @if(session('success'))<div class="mb-4 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-green-800 text-sm">{{ session('success') }}</div>@endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <form method="POST" action="{{ route('contensio-watermark.settings.save') }}" class="lg:col-span-2 space-y-6">
            @csrf

            <div class="bg-white border border-gray-200 rounded-xl p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">{{ __($t . '.form.general_section') }}</h2>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="enabled" value="1" {{ $config['enabled'] ? 'checked' : '' }}
                           class="mt-0.5 rounded border-gray-300 text-ember-500 focus:ring-ember-400">
                    <span>
                        <span class="block text-sm font-medium text-gray-700">{{ __($t . '.form.enabled') }}</span>
                        <span class="block text-xs text-gray-500">{{ __($t . '.form.enabled_hint') }}</span>
                    </span>
                </label>

                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __($t . '.form.type') }}</label>
                    <select name="type" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <option value="text"  {{ $config['type'] === 'text'  ? 'selected' : '' }}>{{ __($t . '.form.type_text') }}</option>
                        <option value="image" {{ $config['type'] === 'image' ? 'selected' : '' }}>{{ __($t . '.form.type_image') }}</option>
                    </select>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">{{ __($t . '.form.text_section') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __($t . '.form.text') }}</label>
                        <input type="text" name="text" value="{{ $config['text'] }}" maxlength="200"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __($t . '.form.text_color') }}</label>
                        <input type="color" name="text_color" value="{{ $config['text_color'] }}" required
                               class="w-full h-10 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __($t . '.form.font_size') }}</label>
                        <input type="number" name="font_size" value="{{ $config['font_size'] }}" required min="8" max="200"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">{{ __($t . '.form.image_section') }}</h2>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __($t . '.form.image_url') }}</label>
                    <input type="url" name="image_url" value="{{ $config['image_url'] }}" maxlength="500"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <p class="text-xs text-gray-500 mt-1">{{ __($t . '.form.image_url_hint') }}</p>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">{{ __($t . '.form.placement_section') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __($t . '.form.position') }}</label>
                        <select name="position" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                            @foreach($positions as $pos)
                            <option value="{{ $pos }}" {{ $config['position'] === $pos ? 'selected' : '' }}>
                                {{ __($t . '.form.positions.' . $pos) }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __($t . '.form.margin') }}</label>
                        <input type="number" name="margin" value="{{ $config['margin'] }}" required min="0" max="500"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <p class="text-xs text-gray-500 mt-1">{{ __($t . '.form.margin_hint') }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __($t . '.form.opacity') }}</label>
                        <input type="number" name="opacity" value="{{ $config['opacity'] }}" required min="0" max="100"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __($t . '.form.scale') }}</label>
                        <input type="number" name="scale" value="{{ $config['scale'] }}" required min="1" max="100"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <p class="text-xs text-gray-500 mt-1">{{ __($t . '.form.scale_hint') }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">{{ __($t . '.form.filters_section') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __($t . '.form.min_width') }}</label>
                        <input type="number" name="min_width" value="{{ $config['min_width'] }}" required min="0"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __($t . '.form.min_height') }}</label>
                        <input type="number" name="min_height" value="{{ $config['min_height'] }}" required min="0"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __($t . '.form.extensions') }}</label>
                        <div class="flex flex-wrap gap-4">
                            @foreach(['jpg', 'jpeg', 'png', 'webp'] as $ext)
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" name="extensions[]" value="{{ $ext }}"
                                       {{ in_array($ext, $config['extensions'], true) ? 'checked' : '' }}
                                       class="rounded border-gray-300 text-ember-500 focus:ring-ember-400">
                                {{ strtoupper($ext) }}
                            </label>
                            @endforeach
                        </div>
                        <p class="text-xs text-gray-500 mt-1">{{ __($t . '.form.extensions_hint') }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">{{ __($t . '.form.output_section') }}</h2>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __($t . '.form.jpeg_quality') }}</label>
                    <input type="number" name="jpeg_quality" value="{{ $config['jpeg_quality'] }}" required min="50" max="100"
                           class="w-full max-w-xs border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <p class="text-xs text-gray-500 mt-1">{{ __($t . '.form.jpeg_quality_hint') }}</p>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                        class="bg-ember-500 hover:bg-ember-600 text-white text-sm font-semibold px-4 py-2 rounded-lg transition-colors">
                    {{ __($t . '.form.save') }}
                </button>
            </div>
        </form>

        {{-- Preview pane --}}
        <div class="lg:col-span-1">
            <div class="bg-white border border-gray-200 rounded-xl p-5 sticky top-6">
                <h3 class="text-sm font-semibold text-gray-900 mb-2">{{ __($t . '.form.preview_title') }}</h3>
                <p class="text-xs text-gray-500 mb-3">{{ __($t . '.form.preview_hint') }}</p>
                @if($gdOk)
                <img id="wm-preview" src="{{ route('contensio-watermark.preview') }}?v={{ time() }}"
                     alt="Preview" class="w-full rounded-lg border border-gray-200">
                <button type="button" onclick="document.getElementById('wm-preview').src = @json(route('contensio-watermark.preview')) + '?v=' + Date.now();"
                        class="mt-3 w-full text-sm border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 px-3 py-1.5 rounded-lg">
                    <i class="bi bi-arrow-clockwise"></i> {{ __($t . '.form.preview_reload') }}
                </button>
                @else
                <p class="text-sm text-gray-400">{{ __($t . '.gd_missing') }}</p>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection
