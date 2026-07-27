@extends('layouts.admin')
@section('title', 'Edit Partner - Admin')
@section('page_title', 'Edit Partner')
@section('page_subtitle', 'Perbarui detail partner dan URL logo jika diperlukan.')

@section('content')
<div class="bg-white rounded-[2.5rem] border border-slate-100 shadow-sm p-8 max-w-3xl">
    <form action="{{ route('partners.update', $partner->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-sm font-bold text-slate-700 mb-3">Nama Partner</label>
            <input type="text" name="name" value="{{ old('name', $partner->name) }}" required
                class="w-full px-5 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-600 outline-none transition font-medium" placeholder="Contoh: Bank ABC">
            @error('name') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-700 mb-3">Logo Partner</label>
            <div class="flex items-center gap-4 mb-4">
                <div class="w-24 h-24 rounded-3xl overflow-hidden bg-slate-100 border border-slate-200">
                    <img src="{{ $partner->logo_url }}" alt="Logo {{ $partner->name }}" class="object-contain w-full h-full">
                </div>
                <span class="text-slate-500 text-sm">Logo saat ini ditampilkan. Unggah file baru untuk mengganti.</span>
            </div>
            <input type="file" name="logo_url" accept="image/*"
                class="w-full text-sm text-slate-600 file:border-0 file:bg-indigo-600 file:text-white file:px-4 file:py-3 file:rounded-2xl file:font-bold bg-slate-50 border-2 border-slate-100 rounded-2xl focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-600 outline-none transition">
            <p class="text-slate-500 text-sm mt-2">Biarkan kosong jika tidak ingin mengganti logo.</p>
            @error('logo_url') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
        </div>

        <div class="flex flex-wrap gap-3 items-center">
            <button type="submit" class="px-6 py-3 bg-indigo-600 text-white rounded-2xl font-bold shadow-lg shadow-indigo-100 hover:bg-indigo-700 active:scale-95 transition">Perbarui Partner</button>
            <a href="{{ route('partners.index') }}" class="px-6 py-3 text-slate-500 font-bold hover:text-slate-800 transition">Batal</a>
        </div>
    </form>
</div>
@endsection