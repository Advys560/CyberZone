@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'bg-slate-950 border-slate-700 text-slate-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm']) }}>