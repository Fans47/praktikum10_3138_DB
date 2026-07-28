@extends('layouts.app')
@section('title', 'Daftar Organizer')
@section('content')
<div class="max-w-2xl mx-auto py-12">
    <div class="bg-white p-8 rounded-xl shadow-sm">
        <h2 class="text-2xl font-bold mb-4">Pendaftaran Organizer</h2>
        <form action="{{ route('organizer.register.post') }}" method="POST">
            @csrf
            <div class="mb-4">
                <label class="block text-sm font-bold mb-1">Nama Organizer</label>
                <input type="text" name="organizer_name" value="{{ old('organizer_name') }}" class="w-full border rounded px-3 py-2" required>
                @error('organizer_name')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="mb-4">
                <label class="block text-sm font-bold mb-1">Deskripsi (opsional)</label>
                <textarea name="organizer_description" class="w-full border rounded px-3 py-2">{{ old('organizer_description') }}</textarea>
                @error('organizer_description')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <hr class="my-4">
            <div class="mb-4">
                <label class="block text-sm font-bold mb-1">Nama Pemilik (owner)</label>
                <input type="text" name="owner_name" value="{{ old('owner_name') }}" class="w-full border rounded px-3 py-2" required>
                @error('owner_name')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="mb-4">
                <label class="block text-sm font-bold mb-1">Email Pemilik</label>
                <input type="email" name="owner_email" value="{{ old('owner_email') }}" class="w-full border rounded px-3 py-2" placeholder="contoh@organizer.com" required>
                <p class="mt-1 text-xs text-slate-500">Email harus menggunakan domain <span class="font-bold">@organizer.com</span>.</p>
                @error('owner_email')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="mb-4">
                <label class="block text-sm font-bold mb-1">Password</label>
                <input type="password" name="password" class="w-full border rounded px-3 py-2" required>
                @error('password')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="mb-4">
                <label class="block text-sm font-bold mb-1">Konfirmasi Password</label>
                <input type="password" name="password_confirmation" class="w-full border rounded px-3 py-2" required>
            </div>
            <div class="text-right">
                <button class="px-6 py-3 bg-indigo-600 text-white rounded-2xl font-bold">Daftar</button>
            </div>
        </form>
    </div>
</div>
@endsection
