@extends('layouts.app')
@section('title', 'Checkout - ' . $event->title)
@section('content')
    <main class="max-w-3xl mx-auto px-6 py-20">
        <div class="mb-12">
            <a href="{{ route('events.show', $event->id) }}" class="text-indigo-600 font-bold flex items-center gap-2 mb-6">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Kembali ke Event
            </a>
            <h1 class="text-4xl font-extrabold">Checkout</h1>
            <p class="text-slate-500 mt-2">Lengkapi data Anda untuk mendapatkan tiket.</p>
        </div>

        @if (session('error'))
            <div class="mb-6 p-4 bg-red-100 text-red-700 rounded-xl font-bold">
                {{ session('error') }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-8">
            <!-- Summary Card -->
            <div class="bg-white rounded-3xl border border-slate-200 p-8 shadow-sm">
                <h3 class="text-xl font-bold mb-6 border-b pb-4">Pesanan Anda</h3>
                <div class="flex gap-6 items-start">
                    <img src="{{ $event->poster_url ?? 'https://placehold.co/200x200' }}"
                        alt="Event" class="w-24 h-24 rounded-2xl object-cover">
                    <div>
                        <h4 class="font-extrabold text-lg">{{ $event->title }}</h4>
                        <p class="text-slate-500">{{ $event->date->format('d M Y') }} • {{ $event->location }}</p>
                        <p class="text-indigo-600 font-bold mt-2">1 x Rp {{ number_format($event->price, 0, ',', '.') }}</p>
                    </div>
                </div>
                <div class="mt-8 pt-6 border-t space-y-3">
                    <div class="flex justify-between text-slate-500">
                        <span>Harga Tiket</span>
                        <span>Rp {{ number_format($event->price, 0, ',', '.') }}</span>
                    </div>
                    @if ($event->price > 0)
                        <div class="flex justify-between text-slate-500">
                            <span>Biaya Layanan</span>
                            <span>Rp 5.000</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-2xl font-black mt-4 pt-4 border-t">
                        <span>Total Bayar</span>
                        <span class="text-indigo-600">
                            @if ($event->price > 0)
                                Rp {{ number_format($event->price + 5000, 0, ',', '.') }}
                            @else
                                Gratis
                            @endif
                        </span>
                    </div>
                </div>
            </div>

            <!-- Reservation Status Card -->
            <div class="bg-gradient-to-r from-indigo-50 to-blue-50 rounded-3xl border border-indigo-200 p-8 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-bold text-indigo-900 mb-2">⏱️ Informasi Pemesanan Tiket</h3>
                        <p class="text-indigo-700 mb-4">Ketika Anda checkout, tiket Anda akan langsung di-reserve untuk 15 menit. Setelah itu, jika pembayaran belum selesai, tiket akan kembali tersedia untuk pembeli lain.</p>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div class="bg-white rounded-2xl p-4">
                                <p class="text-sm text-slate-500 font-semibold uppercase">Total Stok</p>
                                <p class="text-3xl font-black text-indigo-600">{{ $event->stock }}</p>
                            </div>
                            <div class="bg-white rounded-2xl p-4">
                                <p class="text-sm text-slate-500 font-semibold uppercase">Tersedia Sekarang</p>
                                <p class="text-3xl font-black {{ $availableStock > 0 ? 'text-green-600' : 'text-red-600' }}">
                                    {{ $availableStock }}
                                </p>
                            </div>
                        </div>

                        @if ($availableStock === 0)
                            <div class="mt-4 p-3 bg-red-100 border border-red-300 rounded-xl text-red-700 text-sm font-medium">
                                ⚠️ Stok sedang habis karena ada pembelian lain. Mohon tunggu atau coba beberapa menit lagi.
                            </div>
                        @else
                            <div class="mt-4 p-3 bg-green-100 border border-green-300 rounded-xl text-green-700 text-sm font-medium">
                                ✅ Masih ada {{ $availableStock }} tiket tersedia untuk Anda!
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Form Card -->
            <div class="bg-white rounded-3xl border border-slate-200 p-8 shadow-sm">
                <h3 class="text-xl font-bold mb-6 italic text-indigo-600 underline underline-offset-8">📦 Data Pemesan</h3>
                @auth
                    <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
                        Anda sedang masuk sebagai <span class="font-semibold">{{ Auth::user()->name }}</span>. Data pemesan akan diisi otomatis dari akun Anda.
                    </div>
                @else
                    <div class="mb-6 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <p class="mb-3 text-sm font-semibold text-slate-700">Login instan dengan Google untuk mempercepat pemesanan tiket.</p>
                        <a href="{{ route('auth.google', ['redirect' => route('checkout.create', $event->id)]) }}" class="inline-flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 font-semibold text-slate-700 shadow-sm transition hover:border-indigo-600 hover:text-indigo-600">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path fill="#4285F4" d="M21.805 10.023h-9.77v3.955h5.612c-.24 1.27-.96 2.35-2.04 3.07v2.55h3.3c1.93-1.78 3.04-4.4 3.04-7.52 0-.7-.06-1.37-.14-2.01z"/><path fill="#34A853" d="M12.035 22c2.75 0 5.06-.9 6.75-2.46l-3.3-2.55c-.9.61-2.06.97-3.45.97-2.65 0-4.9-1.79-5.7-4.2H2.95v2.63A10 10 0 0 0 12.035 22z"/><path fill="#FBBC05" d="M6.335 12.76A6.01 6.01 0 0 1 6.335 9.24V6.61H2.95a10 10 0 0 0 0 12.3l3.385-2.15z"/><path fill="#EA4335" d="M12.035 6.16c1.5 0 2.84.52 3.9 1.54l2.92-2.92A9.95 9.95 0 0 0 12.035 2a10 10 0 0 0-9.085 5.61l3.385 2.63c.8-2.41 3.05-4.2 5.7-4.2z"/></svg>
                            Continue with Google
                        </a>
                    </div>
                @endauth
                <form action="{{ route('checkout.store', $event->id) }}" method="POST" class="space-y-6">
                    @csrf
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2 uppercase tracking-wide">Nama
                            Lengkap</label>
                        <input type="text" name="customer_name" placeholder="Masukkan nama sesuai identitas"
                            class="w-full px-5 py-4 bg-white border-2 border-slate-100 rounded-2xl focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-600 outline-none transition font-medium"
                            required value="{{ old('customer_name', Auth::check() ? Auth::user()->name : '') }}">
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2 uppercase tracking-wide">Email
                                Aktif</label>
                            <input type="email" name="customer_email" placeholder="contoh@gmail.com"
                                class="w-full px-5 py-4 bg-white border-2 border-slate-100 rounded-2xl focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-600 outline-none transition font-medium"
                                required value="{{ old('customer_email', Auth::check() ? Auth::user()->email : '') }}">
                            <p class="text-[10px] text-slate-400 mt-2 font-bold uppercase tracking-tighter">*E-Ticket
                                akan dikirim ke email ini</p>
                        </div>
                        <div>

                            <label class="block text-sm font-bold text-slate-700 mb-2 uppercase tracking-wide">No.
                                WhatsApp</label>
                            <input type="tel" name="customer_phone" placeholder="08xxxxxxx"
                                class="w-full px-5 py-4 bg-white border-2 border-slate-100 rounded-2xl focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-600 outline-none transition font-medium"
                                required value="{{ old('customer_phone') }}">
                        </div>
                    </div>

                    <button type="submit"
                        class="w-full py-5 bg-indigo-600 text-white rounded-2xl font-black text-xl shadow-xl shadow-indigo-200 hover:bg-indigo-700 active:scale-95 transition-all">
                        @if ($event->price > 0)
                            Lanjut Pembayaran
                        @else
                            Konfirmasi Gratis
                        @endif
                    </button>
                    <p class="text-center text-xs text-slate-400">Dengan menekan tombol di atas, Anda menyetujui Syarat
                        & Ketentuan kami.</p>
                </form>
            </div>

        </div>
    </main>
@endsection
