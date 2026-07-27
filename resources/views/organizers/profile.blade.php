@extends('layouts.app')

@section('content')
<main class="max-w-7xl mx-auto px-6 py-20">
    <section class="bg-white rounded-[2rem] border border-slate-200 shadow-sm p-8 md:p-10">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.2em] text-indigo-600">Profil Penyelenggara</p>
                <h1 class="text-3xl font-black mt-2">ABP Productions</h1>
                <p class="text-slate-500 mt-3">Rekam jejak rating dan review dari setiap acara yang pernah diselenggarakan.</p>
            </div>
            <div class="rounded-2xl bg-indigo-50 px-6 py-4 text-center">
                <p class="text-4xl font-black text-indigo-700">{{ number_format($averageRating, 1) }}</p>
                <p class="text-sm text-slate-500">{{ $reviewCount }} ulasan</p>
            </div>
        </div>

        <div class="mt-10 grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-4">
                <h2 class="text-xl font-bold">Review Terbaru</h2>
                @forelse($allReviews as $review)
                    <div class="rounded-2xl border border-slate-200 p-5 bg-slate-50">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="font-bold text-slate-800">{{ $review->customer_name }}</p>
                                <p class="text-sm text-slate-500">{{ $review->event->title ?? 'Acara' }} • {{ $review->created_at->translatedFormat('d M Y') }}</p>
                            </div>
                            <div class="text-amber-500 font-bold">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</div>
                        </div>
                        @if($review->comment)
                            <p class="mt-4 text-slate-600 leading-relaxed">{{ $review->comment }}</p>
                        @endif
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-200 p-6 text-center text-slate-500">Belum ada review untuk penyelenggara ini.</div>
                @endforelse
            </div>

            <div class="space-y-4">
                <h2 class="text-xl font-bold">Riwayat Acara</h2>
                @forelse($events as $event)
                    <div class="rounded-2xl border border-slate-200 p-5">
                        <p class="font-bold text-slate-800">{{ $event->title }}</p>
                        <p class="text-sm text-slate-500 mt-2">{{ $event->date ? $event->date->translatedFormat('d M Y') : '-' }}</p>
                        <div class="mt-3 text-sm text-amber-500">
                            @php $eventRating = $event->reviews->isNotEmpty() ? round($event->reviews->avg('rating'), 1) : 0; @endphp
                            <span class="font-semibold text-slate-700">{{ number_format($eventRating, 1) }}</span>
                            <span class="text-slate-500">({{ $event->reviews->count() }} review)</span>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-200 p-6 text-center text-slate-500">Belum ada acara tersimpan.</div>
                @endforelse
            </div>
        </div>
    </section>
</main>
@endsection
