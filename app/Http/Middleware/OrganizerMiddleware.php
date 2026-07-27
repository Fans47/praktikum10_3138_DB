<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class OrganizerMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check: user harus authenticated dan role organizer
        if (!Auth::check() || Auth::user()->role !== 'organizer') {
            return redirect()->route('home')->with('error', 'Akses penyelenggara dibatasi.');
        }
        
        // Check: user harus terhubung ke organizer entity
        if (!Auth::user()->organizer_id) {
            return redirect()->route('home')->with('error', 'Anda harus terdaftar sebagai organizer terlebih dahulu.');
        }

        // Check: organizer harus berstatus active (sudah disetujui admin)
        $organizer = \App\Models\Organizer::find(Auth::user()->organizer_id);
        if (! $organizer || $organizer->status !== 'active') {
            return redirect()->route('home')->with('error', 'Akun organizer Anda belum disetujui oleh admin.');
        }

        return $next($request);
    }
}
