<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Honeypot y Time-trap CAPTCHA Alternativo -->
        @php
            $captchaTime = time();
            $sessionId = app()->environment('testing') ? 'test-session-id' : request()->session()->getId();
            $captchaSign = hash_hmac('sha256', $captchaTime . '|' . $sessionId, config('app.key'));
        @endphp
        
        <!-- Campo Honeypot Oculto (dejar completamente vacío) -->
        <div style="display: none; visibility: hidden; position: absolute; left: -9999px;" aria-hidden="true">
            <label for="secondary_email">Correo Alternativo (Dejar en blanco)</label>
            <input type="text" id="secondary_email" name="secondary_email" autocomplete="off" tabindex="-1" value="">
            
            <label for="website_url">Sitio Web (Dejar en blanco)</label>
            <input type="text" id="website_url" name="website_url" autocomplete="off" tabindex="-1" value="">
        </div>

        <!-- Campos de control de tiempo y firma -->
        <input type="hidden" name="captcha_time" value="{{ $captchaTime }}">
        <input type="hidden" name="captcha_sign" value="{{ $captchaSign }}">

        <!-- Mensaje de error general para CAPTCHA -->
        @if ($errors->has('captcha_time'))
            <div class="mb-6 flex items-start p-4 text-sm text-red-800 bg-red-50 border border-red-300 rounded-lg dark:bg-gray-800 dark:text-red-400 dark:border-red-800 shadow-sm" role="alert">
                <svg class="flex-shrink-0 inline w-5 h-5 me-3 mt-[2px]" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM10 15a1 1 0 1 1 0-2 1 1 0 0 1 0 2Zm1-4a1 1 0 0 1-2 0V6a1 1 0 0 1 2 0v5Z"/>
                </svg>
                <div>
                    <span class="font-bold block mb-1">¡Acción bloqueada!</span>
                    {{ $errors->first('captcha_time') }}
                </div>
            </div>
        @endif

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
