@props(['title'])
<p {{ $attributes->merge(['class' => 'text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-3 px-1']) }}>{{ $title }}</p>
