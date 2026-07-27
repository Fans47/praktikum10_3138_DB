<?php

namespace App\Http\Controllers;

use App\Models\Organizer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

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
            'owner_email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        // Create organizer (pending verification)
        $organizer = Organizer::create([
            'name' => $data['organizer_name'],
            'description' => $data['organizer_description'] ?? null,
            'status' => 'pending_verification',
        ]);

        // Create owner user linked to organizer
        $user = User::create([
            'name' => $data['owner_name'],
            'email' => $data['owner_email'],
            'password' => $data['password'],
            'role' => 'organizer',
            'organizer_id' => $organizer->id,
            'organizer_role' => 'owner',
            'is_active' => false,
        ]);

        return redirect()->route('home')->with('success', 'Pendaftaran organizer telah diterima dan menunggu persetujuan admin.');
    }
}
