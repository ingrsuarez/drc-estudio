<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.login')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="min-h-screen flex flex-col md:flex-row">
    <div
        class="hidden md:flex md:w-3/5 relative flex-col p-10 lg:p-16 overflow-hidden min-h-screen"
        style="background: linear-gradient(155deg, #092B4D 0%, #0c3d68 58%, #008D77 160%);"
    >
        <div class="pointer-events-none absolute inset-0 flex items-center justify-center opacity-20">
            <img src="{{ asset('images/logo-drc.png') }}" alt="" class="w-[min(70%,26rem)] h-auto object-contain" decoding="async">
        </div>

        <div class="relative z-10 flex items-center gap-3">
            <img src="{{ asset('images/logo-drc.png') }}" class="h-12 w-auto object-contain" alt="DRC Estudio">
            <div>
                <div class="text-white font-bold text-lg tracking-tight">DRC Estudio</div>
                <div class="text-white/60 text-xs">Estudio contable</div>
            </div>
        </div>

        <div class="relative z-10 flex-1 flex flex-col justify-center">
            <div class="text-white/60 text-xs tracking-widest uppercase mb-4">— Estudio contable</div>
            <h1 class="text-4xl lg:text-5xl font-bold text-white leading-tight mb-4">
                Los números de tus clientes,<br>
                <span class="text-[#5ee0cb]">en un solo lugar</span>
            </h1>
            <p class="text-white/70 text-sm leading-relaxed max-w-sm">
                Tableros, caja y vencimientos del estudio. Cada cliente ve solo lo suyo.
            </p>
        </div>
    </div>

    <div class="w-full md:w-2/5 flex flex-col items-center justify-center bg-white px-8 py-12 lg:px-14 min-h-screen">
        <div class="md:hidden mb-8 text-center">
            <img src="{{ asset('images/logo-drc.png') }}" class="h-16 w-auto object-contain mx-auto" alt="DRC Estudio">
            <p class="mt-3 text-xl font-bold text-[#092B4D]">DRC Estudio</p>
        </div>

        <div class="w-full max-w-sm flex-1 flex flex-col justify-center">
            <h2 class="text-2xl font-bold text-gray-900 mb-1">Iniciá sesión</h2>
            <p class="text-sm text-gray-500 mb-8">Ingresá con tus credenciales para acceder al sistema.</p>

            <x-auth-session-status class="mb-6" :status="session('status')" />

            <form wire:submit="login">
                <div class="mb-4">
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Correo electrónico</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                            </svg>
                        </span>
                        <input
                            wire:model="form.email"
                            id="email"
                            name="email"
                            type="email"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="nombre@empresa.com"
                            class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#008D77] focus:border-transparent"
                        >
                    </div>
                    <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
                </div>

                <div class="mb-4" x-data="{ showPass: false }">
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Contraseña</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                            </svg>
                        </span>
                        <input
                            wire:model="form.password"
                            id="password"
                            name="password"
                            x-bind:type="showPass ? 'text' : 'password'"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="w-full pl-10 pr-10 py-3 border border-gray-200 rounded-lg text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#008D77] focus:border-transparent"
                        >
                        <button
                            type="button"
                            x-on:click="showPass = !showPass"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600"
                            tabindex="-1"
                            aria-label="Mostrar u ocultar contraseña"
                        >
                            <svg x-show="!showPass" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.641 0-8.58-3.007-9.964-7.178z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <svg x-show="showPass" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                    <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
                </div>

                <div class="flex items-center justify-between gap-4 mb-6 flex-wrap">
                    <label for="remember" class="flex items-center gap-2 cursor-pointer">
                        <input wire:model="form.remember" id="remember" type="checkbox" name="remember" class="rounded border-gray-300 text-[#008D77] shadow-sm focus:ring-[#008D77]">
                        <span class="text-sm text-gray-600">Recordarme</span>
                    </label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" wire:navigate class="text-sm text-gray-600 hover:text-gray-900">
                            ¿Olvidaste tu contraseña?
                        </a>
                    @endif
                </div>

                <button
                    type="submit"
                    class="w-full bg-[#EA6417] hover:bg-[#c45312] text-white font-medium py-3 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#EA6417]"
                    wire:loading.attr="disabled"
                >
                    Iniciar sesión
                </button>
            </form>
        </div>

        <div class="mt-auto pt-10 text-center text-xs text-gray-400 w-full max-w-sm">
            © {{ date('Y') }} DRC Estudio
        </div>
    </div>
</div>
