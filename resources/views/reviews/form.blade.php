@extends('layouts.app')

@section('content')
<main class="max-w-3xl mx-auto px-6 py-20">
    <div class="bg-white rounded-[2rem] border border-slate-200 shadow-sm p-8 md:p-10">
        <div class="mb-8">
            <p class="text-sm font-bold uppercase tracking-[0.2em] text-indigo-600">Review & Rating</p>
            <h1 class="text-3xl font-black mt-2">Beri Rating & Review</h1>
            <p class="text-slate-500 mt-3">Bagikan pengalaman Anda setelah acara selesai agar calon pembeli lain lebih percaya.</p>
        </div>

        <div class="rounded-2xl bg-slate-50 p-6 mb-8">
            <p class="text-sm text-slate-500">Acara</p>
            <h2 class="text-xl font-bold text-slate-800">{{ $transaction->event->title }}</h2>
            <p class="text-sm text-slate-500 mt-2">Order ID: {{ $transaction->order_id }}</p>
        </div>

        <form action="{{ route('reviews.store', $transaction->order_id) }}" method="POST" class="space-y-6">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">Pilih rating</label>
                <div class="flex items-center gap-3">
                    @for ($i = 1; $i <= 5; $i++)
                        <label class="flex items-center gap-2 text-sm font-medium text-slate-600">
                            <input type="radio" name="rating" value="{{ $i }}" class="h-4 w-4 text-indigo-600" {{ $i == 5 ? 'checked' : '' }}>
                            <span>{{ $i }} <span class="text-amber-500">★</span></span>
                        </label>
                    @endfor
                </div>
            </div>

            <div>
                <label for="comment" class="block text-sm font-semibold text-slate-700 mb-2">Testimoni</label>
                <textarea id="comment" name="comment" rows="5" class="w-full rounded-2xl border border-slate-200 px-4 py-3 focus:border-indigo-500 focus:outline-none" placeholder="Ceritakan pengalaman Anda selama acara berlangsung..."></textarea>
            </div>

            <div class="flex items-center gap-4">
                <button type="submit" class="px-6 py-3 bg-indigo-600 text-white rounded-2xl font-bold hover:bg-indigo-700 transition">Kirim Review</button>
                <a href="{{ route('home') }}" class="text-sm font-semibold text-slate-500 hover:text-indigo-600">Batal</a>
            </div>
        </form>
    </div>
</main>
@endsection
