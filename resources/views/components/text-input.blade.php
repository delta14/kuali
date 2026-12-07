@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 bg-gray-50 focus:bg-indigo-50 focus:border-indigo-500 focus:ring-indigo-500 rounded-full px-4 py-2.5 shadow-sm transition-colors']) }}>
