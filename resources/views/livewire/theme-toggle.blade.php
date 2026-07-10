{{-- El flip de tema es 100% cliente (síncrono, cero parpadeo aunque la red
     esté lenta); $wire.setTheme solo persiste en background. Livewire nunca
     morphea <html>, así que la clase `dark` no se revierte en updates. --}}
<div
    x-data="{
        dark: document.documentElement.classList.contains('dark'),
        flip() {
            this.dark = ! this.dark;
            document.documentElement.classList.toggle('dark', this.dark);
            document.cookie = 'theme=' + (this.dark ? 'dark' : 'light') + ';path=/;max-age=31536000;SameSite=Lax';
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark: this.dark } }));
            $wire.setTheme(this.dark ? 'dark' : 'light');
        },
    }"
>
    <button type="button" @click="flip()"
        class="flex h-10 w-10 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-700/50 dark:hover:text-gray-200 transition"
        :aria-label="dark ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro'">
        {{-- Luna: visible en tema claro (invita a activar el oscuro) --}}
        <svg x-show="! dark" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M20.3 14.6A8.1 8.1 0 0 1 9.4 3.7a8.1 8.1 0 1 0 10.9 10.9z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        {{-- Sol: visible en tema oscuro --}}
        <svg x-show="dark" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="1.6" />
            <path d="M12 2.5v2M12 19.5v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2.5 12h2M19.5 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
        </svg>
    </button>
</div>
