@php
    $title = $title ?? 'Aucun résultat IA disponible';
    $description = $description ?? 'Cette fonctionnalité n’a pas encore produit de résultat exploitable.';
@endphp

<div class="rounded-[26px] border border-dashed border-slate-300 bg-gradient-to-br from-slate-50 via-white to-slate-100 px-6 py-10 text-center shadow-sm dark:border-slate-700 dark:from-slate-900 dark:via-slate-900 dark:to-slate-950">
    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-white text-slate-500 shadow-sm dark:bg-slate-800 dark:text-slate-300">
        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M4.93 19h14.14c1.54 0 2.5-1.67 1.73-3L13.73 3c-.77-1.33-2.69-1.33-3.46 0L3.2 16c-.77 1.33.19 3 1.73 3z" />
        </svg>
    </div>

    <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ $title }}</h3>
    <p class="mx-auto mt-3 max-w-2xl text-sm leading-7 text-slate-600 dark:text-slate-400">{{ $description }}</p>
</div>
