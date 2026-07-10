@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 dark:focus:border-primary-500 dark:focus:ring-primary-500 rounded-md shadow-sm']) }}>
