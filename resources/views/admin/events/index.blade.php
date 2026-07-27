@extends('layouts.admin')
@section('title', 'Kelola Event - Admin')
@section('page_title', 'Kelola Event')
@section('page_subtitle', 'Buat dan atur acara seru Anda di sini.')

@section('content')
<div class="mb-4 text-right">
    <a href="{{ route('admin.events.create') }}" class="inline-block px-6 py-3 bg-indigo-600 text-white rounded-2xl font-bold shadow-lg shadow-indigo-100 hover:bg-indigo-700 active:scale-95 transition">
        + Tambah Event Baru
    </a>
</div>

<div class="bg-white rounded-[2.5rem] border border-slate-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 text-slate-400 uppercase text-[10px] font-black tracking-widest">
                <tr>
                    <th class="px-8 py-4 w-16">No</th>
                    <th class="px-8 py-4">Poster</th>
                    <th class="px-8 py-4">Event</th>
                    <th class="px-8 py-4">Harga / Stok</th>
                    <th class="px-8 py-4">Status</th>
                    <th class="px-8 py-4">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y border-t">
                @forelse($events as $index => $event)
                <tr class="hover:bg-slate-50/50 transition">
                    <td class="px-8 py-6 font-bold text-slate-400">{{ $events->firstItem() + $index }}</td>
                    <td class="px-8 py-6">
                        <img src="{{ $event->poster_url ?? 'https://placehold.co/16x20' }}" class="w-16 h-20 rounded-xl object-cover shadow-sm">
                    </td>
                    <td class="px-8 py-6">
                        <p class="font-black text-slate-800">{{ $event->title }}</p>
                        <p class="text-xs text-slate-400">{{ $event->category->name ?? '-' }} • {{ $event->date }}</p>
                    </td>
                    <td class="px-8 py-6">
                        <p class="font-bold text-indigo-600">Rp {{ number_format($event->price, 0, ',', '.') }}</p>
                        <p class="text-xs text-slate-400">Stok: {{ $event->stock }}</p>
                    </td>
                    <td class="px-8 py-6">
                        <span class="px-3 py-1 rounded-xl text-xs font-bold {{ $event->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($event->status === 'pending_approval' ? 'bg-yellow-50 text-yellow-700' : 'bg-rose-50 text-rose-700') }}">{{ ucfirst(str_replace('_', ' ', $event->status)) }}</span>
                    </td>

                    <td class="px-8 py-6">
                        <div class="flex gap-2">
                            <!-- Catatan Modul: Deretan tombol fitur modifikasi (U dan D) akan ditanamkan pada tahap berikutnya -->

                            <a href="{{ route('admin.events.edit', $event->id) }}" class="p-2.5 bg-indigo-50 text-indigo-600 rounded-xl hover:bg-indigo-600 hover:text-white transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 00-2 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </a>


                            @if($event->status === 'pending_approval')
                                <form action="{{ route('admin.events.approve', $event->id) }}" method="POST" onsubmit="return confirm('Setujui event ini?');">
                                    @csrf
                                    <button type="submit" class="p-2.5 bg-emerald-50 text-emerald-600 rounded-xl hover:bg-emerald-600 hover:text-white transition">Setujui</button>
                                </form>

                                <form id="reject-event-{{ $event->id }}" action="{{ route('admin.events.reject', $event->id) }}" method="POST" onsubmit="return confirm('Tolak event ini?');">
                                    @csrf
                                    <input type="hidden" name="notes" id="reject-notes-{{ $event->id }}" value="">
                                    <button type="button" onclick="askRejectNotes({{ $event->id }})" class="p-2.5 bg-rose-50 text-rose-600 rounded-xl hover:bg-rose-600 hover:text-white transition">Tolak</button>
                                </form>
                            @endif

                            <form action="{{ route('admin.events.destroy', $event->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus acara ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-2.5 bg-rose-50 text-rose-600 rounded-xl hover:bg-rose-600 hover:text-white transition">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                            </form>

                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-8 py-10 text-center text-slate-500">Belum ada acara yang ditambahkan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-8 py-6 bg-slate-50/50 border-t items-center">
        {{ $events->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script>
function askRejectNotes(id) {
    var notes = prompt('Masukkan catatan penolakan (opsional):');
    if (notes === null) return; // canceled
    var input = document.getElementById('reject-notes-' + id);
    if (input) input.value = notes;
    var form = document.getElementById('reject-event-' + id);
    if (form) form.submit();
}
</script>
@endpush