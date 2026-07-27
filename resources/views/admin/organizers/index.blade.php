@extends('layouts.admin')
@section('title', 'Kelola Organizer - Admin')
@section('page_title', 'Kelola Organizer')
@section('page_subtitle', 'Terima atau tolak pendaftaran organizer di sini.')

@section('content')
<div class="bg-white rounded-[2.5rem] border border-slate-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 text-slate-400 uppercase text-[10px] font-black tracking-widest">
                <tr>
                    <th class="px-8 py-4 w-16">No</th>
                    <th class="px-8 py-4">Nama Organizer</th>
                    <th class="px-8 py-4">Owner / Email</th>
                    <th class="px-8 py-4">Status</th>
                    <th class="px-8 py-4">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y border-t">
                @forelse($organizers as $index => $organizer)
                <tr class="hover:bg-slate-50/50 transition">
                    <td class="px-8 py-6 font-bold text-slate-400">{{ $organizers->firstItem() + $index }}</td>
                    <td class="px-8 py-6">
                        <p class="font-black text-slate-800">{{ $organizer->name }}</p>
                        <p class="text-xs text-slate-400">{{ $organizer->description ?? '-' }}</p>
                    </td>
                    <td class="px-8 py-6">
                        @php $owner = $organizer->getOwner(); @endphp
                        <p class="font-bold">{{ $owner->name ?? '-' }}</p>
                        <p class="text-xs text-slate-400">{{ $owner->email ?? '-' }}</p>
                    </td>
                    <td class="px-8 py-6">
                        <span class="px-3 py-1 rounded-xl text-xs font-bold {{ $organizer->status === 'active' ? 'bg-emerald-50 text-emerald-700' : ($organizer->status === 'pending_verification' ? 'bg-yellow-50 text-yellow-700' : 'bg-rose-50 text-rose-700') }}">{{ ucfirst(str_replace('_', ' ', $organizer->status)) }}</span>
                    </td>
                    <td class="px-8 py-6">
                        <div class="flex gap-2">
                            @if($organizer->status === 'pending_verification')
                                <form action="{{ route('admin.organizers.approve', $organizer->id) }}" method="POST" onsubmit="return confirm('Setujui organizer ini?');">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 bg-emerald-50 text-emerald-700 rounded-xl font-bold">Setujui</button>
                                </form>

                                <form id="reject-organizer-{{ $organizer->id }}" action="{{ route('admin.organizers.reject', $organizer->id) }}" method="POST" onsubmit="return confirm('Tolak organizer ini?');">
                                    @csrf
                                    <input type="hidden" name="reason" id="reject-organizer-notes-{{ $organizer->id }}" value="">
                                    <button type="button" onclick="askRejectOrganizer({{ $organizer->id }})" class="px-4 py-2 bg-rose-50 text-rose-700 rounded-xl font-bold">Tolak</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-8 py-10 text-center text-slate-500">Belum ada pendaftar organizer.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-8 py-6 bg-slate-50/50 border-t items-center">
        {{ $organizers->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script>
function askRejectOrganizer(id) {
    var notes = prompt('Masukkan alasan penolakan (opsional):');
    if (notes === null) return;
    var input = document.getElementById('reject-organizer-notes-' + id);
    if (input) input.value = notes;
    var form = document.getElementById('reject-organizer-' + id);
    if (form) form.submit();
}
</script>
@endpush
