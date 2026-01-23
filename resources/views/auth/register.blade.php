<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F2F4FF] flex justify-center items-center min-h-screen">

<div class="bg-[#5A81FA] p-6 rounded shadow w-[400px]">

    <h2 class="text-white text-xl font-bold mb-6 text-center">Register</h2>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="mb-3">
            <label class="text-white block text-sm mb-1">Nama</label>
            <input type="text" name="name" value="{{ old('name') }}"
                class="w-full border-[#F2F4FF] rounded px-3 py-2" required>
            @error('name')
                <small class="text-red-500">{{ $message }}</small>
            @enderror
        </div>

        <div class="mb-3">
            <label class="text-white block text-sm mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email') }}"
                class="w-full border-[#F2F4FF] rounded px-3 py-2" required>
            @error('email')
                <small class="text-red-500">{{ $message }}</small>
            @enderror
        </div>

        <div class="mb-3">
            <label class="text-white block text-sm mb-1">Password</label>
            <input type="password" name="password"
                class="w-full border-[#F2F4FF] rounded px-3 py-2" required>
            @error('password')
                <small class="text-red-500">{{ $message }}</small>
            @enderror
        </div>

        <div class="mb-4">
            <label class="text-white block text-sm mb-1">Konfirmasi Password</label>
            <input type="password" name="password_confirmation"
                class="w-full border-[#F2F4FF] rounded px-3 py-2" required>
            @error('password_confirmation')
                <small class="text-red-500">{{ $message }}</small>
            @enderror
        </div>

        <button type="submit"
            class="w-full bg-green-600 text-white py-2 rounded hover:bg-green-700">
            Register
        </button>

        <p class="text-white text-sm text-center mt-4">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="text-white-600 underline">
                Login
            </a>
        </p>
    </form>
</div>

</body>
</html>
