<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun — FarmBridge</title>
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
        <h2 class="mt-6 text-2xl font-black text-slate-900">Buat Akun FarmBridge</h2>
        <p class="mt-1 text-xs text-slate-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-bold text-emerald-600 hover:text-emerald-700">Masuk di sini &rarr;</a>
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-6 shadow-xl rounded-3xl border border-slate-200 sm:px-10">

            <form action="{{ route('register.store') }}" method="POST" class="space-y-5">
                @csrf

                <!-- Pilih Role -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Saya Mendaftar Sebagai</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="cursor-pointer">
                            <input type="radio" name="role" value="farmer" class="peer sr-only" {{ old('role', 'farmer') === 'farmer' ? 'checked' : '' }} required>
                            <div class="p-3.5 rounded-2xl border-2 border-slate-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 text-center transition">
                                <span class="text-2xl block mb-1">🌾</span>
                                <span class="text-xs font-extrabold text-slate-900 block">Petani</span>
                                <span class="text-[10px] text-slate-500">Jual &amp; pasok panen</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="role" value="buyer" class="peer sr-only" {{ old('role') === 'buyer' ? 'checked' : '' }} required>
                            <div class="p-3.5 rounded-2xl border-2 border-slate-200 peer-checked:border-blue-600 peer-checked:bg-blue-50 text-center transition">
                                <span class="text-2xl block mb-1">🏢</span>
                                <span class="text-xs font-extrabold text-slate-900 block">Pembeli</span>
                                <span class="text-[10px] text-slate-500">Beli &amp; buka kolektif</span>
                            </div>
                        </label>
                    </div>
                    @error('role')
                        <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Lengkap / Nama Usaha</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required
                        placeholder="Contoh: Andi Wijaya"
                        class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('name') ? 'border-rose-400' : 'border-slate-300' }} text-sm text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    @error('name')
                        <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required
                        placeholder="nama@email.com"
                        class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('email') ? 'border-rose-400' : 'border-slate-300' }} text-sm text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    @error('email')
                        <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Password (Min. 8 Karakter)</label>
                    <input id="password" name="password" type="password" required
                        placeholder="Minimal 8 karakter"
                        class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('password') ? 'border-rose-400' : 'border-slate-300' }} text-sm text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    @error('password')
                        <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Konfirmasi Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                        placeholder="Ulangi password"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>

                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-md shadow-emerald-200 transition">
                    Daftar Sekarang
                </button>
            </form>

            <div class="mt-5 text-center">
                <a href="{{ route('farmbridge.index') }}" class="text-xs text-slate-500 hover:text-slate-700 font-medium">&larr; Kembali ke Beranda</a>
            </div>
        </div>
    </div>

</body>
</html>
