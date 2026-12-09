<x-guest-layout>
    <div class="mb-4">
        <h1 class="text-xl font-bold text-gray-900 mb-1">Lupa Kata Sandi</h1>
        <p class="text-sm text-gray-600">
            {{ __('Lupa kata sandi Anda? Tidak masalah. Masukkan alamat email Anda dan kami akan mengirimkan tautan pengaturan ulang kata sandi melalui email.') }}
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Alamat Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                {{ __('Kirim Tautan Atur Ulang Sandi') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
