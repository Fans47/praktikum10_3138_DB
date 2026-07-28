<?php

namespace App\Http\Controllers;

use App\Models\Organizer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OrganizerRegistrationController extends Controller
{
    public function showRegister()
    {
        return view('organizer.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'organizer_name' => 'required|string|max:255',
            'organizer_description' => 'nullable|string',
            'owner_name' => 'required|string|max:255',
            'owner_email' => ['required', 'email', 'unique:users,email', 'regex:/^[^@\s]+@organizer\.com$/i'],
            'password' => 'required|string|min:6|confirmed',
        ], [
            'owner_email.regex' => 'Email harus berakhiran @organizer.com.',
        ]);

        $slug = Str::slug($data['organizer_name']);
        $baseSlug = $slug;
        $counter = 1;

        while (Organizer::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        // Create organizer (pending verification)
        $organizer = Organizer::create([
            'name' => $data['organizer_name'],
            'slug' => $slug,
            'description' => $data['organizer_description'] ?? null,
            'email' => $data['owner_email'],
            'status' => 'pending_verification',
        ]);

        // Create owner user linked to organizer
        User::create([
            'name' => $data['owner_name'],
            'email' => $data['owner_email'],
            'password' => $data['password'],
            'role' => 'organizer',
            'organizer_id' => $organizer->id,
            'organizer_role' => 'owner',
            'is_active' => false,
        ]);

        return redirect()->route('organizer.register')->with('success', 'Pendaftaran organizer telah diterima dan menunggu persetujuan admin. Silakan tunggu persetujuan admin.');
    }
}
