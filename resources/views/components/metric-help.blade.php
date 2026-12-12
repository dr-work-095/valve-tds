@props(['text'])

<span class="group/help relative ml-1 inline-flex shrink-0 align-middle" tabindex="0" role="img" aria-label="{{ $text }}">
    <i data-lucide="circle-help" class="h-3.5 w-3.5 text-slate-400 transition-colors group-hover/help:text-blue-600 group-focus-within/help:text-blue-600 dark:text-slate-500 dark:group-hover/help:text-blue-400 dark:group-focus-within/help:text-blue-400" aria-hidden="true"></i>
    <span role="tooltip" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 w-56 -translate-x-1/2 rounded-lg bg-slate-900 px-3 py-2 text-left text-[11px] font-normal normal-case leading-relaxed tracking-normal text-white opacity-0 shadow-lg transition-opacity duration-150 group-hover/help:opacity-100 group-focus-within/help:opacity-100 dark:bg-slate-700">{{ $text }}</span>
</span>
