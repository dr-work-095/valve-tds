@props(['text'])

<span class="metric-help" tabindex="0" role="img" aria-label="{{ $text }}">
    <i data-lucide="circle-help" class="metric-help-icon" aria-hidden="true"></i>
    <span role="tooltip" class="metric-help-tooltip">{{ $text }}</span>
</span>
