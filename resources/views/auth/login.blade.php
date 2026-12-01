<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — FarmBridge</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col justify-center py-12 px-4 sm:px-6 lg:px-8">

    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
        <a href="{{ route('farmbridge.index') }}" class="inline-flex items-center space-x-3">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-500 text-white flex items-center justify-center text-2xl shadow-md shadow-emerald-200">
                🌱
            </div>
            <div class="text-left">
                <span class="text-2xl font-extrabold text-slate-900 tracking-tight">Farm<span class="text-emerald-600">Bridge</span></span>
                <p class="text-xs text-slate-500 font-medium">Platform Agribisnis Kolektif &amp; Marketplace</p>
            </div>
        </a>
        <h2 class="mt-6 text-2xl font-black text-slate-900">Masuk ke Akun Anda</h2>
        <p class="mt-1 text-xs text-slate-500">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-bold text-emerald-600 hover:text-emerald-700">Daftar sekarang &rarr;</a>
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-6 shadow-xl rounded-3xl border border-slate-200 sm:px-10">

            @if(session('error'))
                <div data-auto-dismiss="4000" class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 transition-opacity duration-300">
                    {{ session('error') }}
                </div>
            @endif

            @if(session('success'))
                <div data-auto-dismiss="4000" class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-700 transition-opacity duration-300">
                    {{ session('success') }}
                </div>
            @endif
            <script>
                document.querySelectorAll('[data-auto-dismiss]').forEach(function (el) {
                    var ms = parseInt(el.getAttribute('data-auto-dismiss'), 10) || 4000;
                    setTimeout(function () {
                        el.style.opacity = '0';
                        setTimeout(function () { el.remove(); }, 300);
                    }, ms);
                });
            </script>

            <form action="{{ route('login.attempt') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                        placeholder="contoh@farmbridge.com"
                        class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('email') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' }} text-sm text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    @error('email')
                        <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Password</label>
                    <input id="password" name="password" type="password" required
                        placeholder="••••••••"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    @error('password')
                        <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center space-x-2 cursor-pointer text-slate-600">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>Ingat saya</span>
                    </label>
                    <a href="{{ route('farmbridge.index') }}" class="text-slate-500 hover:text-slate-700 font-medium">&larr; Kembali ke Beranda</a>
                </div>

                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-md shadow-emerald-200 transition">
                    Masuk ke FarmBridge
                </button>
            </form>

            <!-- Referensi Akun Seeder Awal untuk Uji Coba -->
            <div class="mt-6 pt-5 border-t border-slate-100">
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Akun Awal (Password: <code class="text-emerald-700 font-mono">password</code>)</p>
                <div class="grid grid-cols-1 gap-1.5 text-[11px] text-slate-600">
                    <div class="flex justify-between bg-slate-50 px-3 py-1.5 rounded-lg border border-slate-200">
                        <span>🌾 Petani 1 (Pak Budi)</span>
                        <code class="font-mono text-slate-800">petani@farmbridge.com</code>
                    </div>
                    <div class="flex justify-between bg-slate-50 px-3 py-1.5 rounded-lg border border-slate-200">
                        <span>🌾 Petani 2 (Bu Siti)</span>
                        <code class="font-mono text-slate-800">siti@farmbridge.com</code>
                    </div>
                    <div class="flex justify-between bg-slate-50 px-3 py-1.5 rounded-lg border border-slate-200">
                        <span>🏢 Pembeli (Restoran)</span>
                        <code class="font-mono text-slate-800">buyer@farmbridge.com</code>
                    </div>
                    <div class="flex justify-between bg-slate-50 px-3 py-1.5 rounded-lg border border-slate-200">
                        <span>🛡️ Admin</span>
                        <code class="font-mono text-slate-800">admin@farmbridge.com</code>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
