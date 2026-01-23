<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F2F4FF] flex justify-center items-center min-h-screen">

<div class="bg-[#5A81FA] p-6 rounded shadow w-[400px]">

    <h2 class="text-white text-xl font-bold mb-6 text-center">Login</h2>

    {{-- Status pesan --}}
    @if (session('status'))
        <div class="text-green-600 text-sm mb-3">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="mb-3">
            <label class="text-white">Email</label>
            <input type="email" name="email" value="{{ old('email') }}"
                class="w-full border-[#F2F4FF] rounded px-3 py-2" required>
            @error('email')
                <small class="text-red-500">{{ $message }}</small>
            @enderror
        </div>

        <div class="mb-3">
            <label class="text-white">Password</label>
            <input type="password" name="password"
                class="w-full border-[#F2F4FF] rounded px-3 py-2" required>
            @error('password')
                <small class="text-red-500">{{ $message }}</small>
            @enderror
        </div>

        <div class="mb-3 flex items-center">
            <input type="checkbox" name="remember" class="mr-2">
            <span class="text-sm text-white">Remember me</span>
        </div>

        <button type="submit"
            class="w-full bg-green-600 text-white py-2 rounded">
            Login
        </button>

        <p class="text-white text-sm text-center mt-4">
            Belum punya akun?
            <a href="{{ route('register') }}" class="text-white-600 underline">
                Daftar
            </a>
        </p>
    </form>
</div>

</body>
</html>
