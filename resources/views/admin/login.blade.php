<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login — {{ config('app.name') ?? 'AI Customer Support Chat Widget' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100">
        <!-- Top header banner with brand colors -->
        <div class="px-8 py-10 text-center text-white relative" style="background-color: #002147;">
            <div class="w-16 h-16 rounded-2xl mx-auto flex items-center justify-center text-2xl font-bold shadow-lg mb-3" style="background-color: #F6931D;">
                AI
            </div>
            <h2 class="text-2xl font-bold">Admin Portal</h2>
            <p class="text-sm text-gray-300 mt-1">{{ config('app.name') ?? 'AI Customer Support Chat Widget' }} </p>
        </div>

        <form method="POST" action="{{ route('admin.login') }}" class="p-8 space-y-6">
            @csrf

            @if($errors->any())
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-xl">
                    {{ $errors->first() }}
                </div>
            @endif

            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-2">Email Address</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] transition">
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-2">Password</label>
                <input type="password" id="password" name="password" required
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] transition">
            </div>

            <div class="flex items-center justify-between">
                <label class="flex items-center space-x-2 text-sm text-gray-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-gray-300 text-[#002147] focus:ring-[#002147]">
                    <span>Remember me</span>
                </label>
            </div>

            <button type="submit"
                class="w-full py-3.5 px-4 text-white font-semibold rounded-xl shadow-md hover:opacity-95 transition focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#002147]"
                style="background-color: #002147;">
                Sign In
            </button>
        </form>
    </div>
</body>
</html>
