@extends('layouts.app')

@section('title', 'Masuk Akun')

@section('content')
<div class="max-w-md mx-auto my-12 bg-white p-8 rounded-2xl shadow-sm border border-slate-200">
    <div class="text-center mb-6">
        <div class="w-12 h-12 bg-blue-600 rounded-xl flex items-center justify-center text-white font-bold text-2xl mx-auto shadow-md">
            CT
        </div>
        <h2 class="text-2xl font-bold text-slate-900 mt-3">Selamat Datang di CargoTrace</h2>
        <p class="text-xs text-slate-500 mt-1">Silakan masuk menggunakan akun demo yang telah disediakan</p>
    </div>

    <!-- Tombol Cepat Akun Demo (Slide 19 demo requirement) -->
    <div class="bg-blue-50/70 border border-blue-200/80 rounded-xl p-3.5 mb-6 text-xs">
        <p class="font-semibold text-blue-900 mb-2 flex items-center gap-1.5">
            <i data-feather="key" class="w-3.5 h-3.5"></i> 1-Klik Akun Demo (Password: <code>password</code>):
        </p>
        <div class="grid grid-cols-3 gap-2">
            <button type="button" onclick="fillDemo('admin@cargotrace.com')" class="bg-purple-100 hover:bg-purple-200 text-purple-800 font-medium py-1.5 px-2 rounded text-center border border-purple-200">
                Admin
            </button>
            <button type="button" onclick="fillDemo('operator@cargotrace.com')" class="bg-blue-100 hover:bg-blue-200 text-blue-800 font-medium py-1.5 px-2 rounded text-center border border-blue-200">
                Operator
            </button>
            <button type="button" onclick="fillDemo('customer@globaltrade.com')" class="bg-emerald-100 hover:bg-emerald-200 text-emerald-800 font-medium py-1.5 px-2 rounded text-center border border-emerald-200">
                Customer
            </button>
        </div>
    </div>

    <form action="{{ route('login') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Alamat Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none transition">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Kata Sandi (Password)</label>
            <input type="password" id="password" name="password" required
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none transition">
        </div>

        <div class="flex items-center justify-between text-xs">
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="remember" class="rounded text-blue-600 focus:ring-blue-500">
                <span class="text-slate-600">Ingat Saya</span>
            </label>
        </div>

        <button type="submit" class="w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-sm shadow transition flex items-center justify-center gap-2">
            <span>Masuk ke Platform</span>
            <i data-feather="arrow-right" class="w-4 h-4"></i>
        </button>
    </form>

    <div class="text-center mt-6 text-xs text-slate-500">
        Belum memiliki akun? 
        <a href="{{ route('register') }}" class="text-blue-600 hover:underline font-semibold">Daftar sebagai Customer</a>
    </div>
</div>

<script>
    function fillDemo(email) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = 'password';
    }
</script>
@endsection
