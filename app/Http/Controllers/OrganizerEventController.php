<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrganizerEventController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // Jika user tidak terhubung ke organizer, return error
        if (!$user->organizer_id) {
            return redirect()->back()->with('error', 'Anda bukan bagian dari organisasi event.');
        }

        $events = Event::where('organizer_id', $user->organizer_id)
            ->with('category')
            ->latest()
            ->paginate(10);
            
        return view('organizer.events.index', compact('events'));
    }

    public function create()
    {
        $categories = Category::all();
        return view('organizer.events.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        
        // Validasi bahwa user adalah bagian dari organizer
        if (!$user->organizer_id) {
            return redirect()->back()->with('error', 'Anda harus tergabung dalam organisasi event terlebih dahulu.');
        }

        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'date' => 'required|date',
            'location' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|numeric|min:1',
            'poster' => 'nullable|image|max:2048',
        ]);

        $data['organizer_id'] = $user->organizer_id; // Assign organizer dari user->organizer_id

        // Organizer-created events require admin approval
        $data['status'] = 'pending_approval';

        if ($request->hasFile('poster')) {
            $data['poster_path'] = $request->file('poster')->store('posters', 'public');
        }

        Event::create($data);

        return redirect()->route('organizer.events.index')->with('success', 'Event berhasil ditambahkan.');
    }

    public function edit(Event $event)
    {
        $this->authorizeEventOwner($event);
        $categories = Category::all();
        return view('organizer.events.edit', compact('event', 'categories'));
    }

    public function update(Request $request, Event $event)
    {
        $this->authorizeEventOwner($event);

        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'date' => 'required|date',
            'location' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|numeric|min:1',
            'poster' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('poster')) {
            if ($event->poster_path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($event->poster_path);
            }
            $data['poster_path'] = $request->file('poster')->store('posters', 'public');
        }

        $event->update($data);
        return redirect()->route('organizer.events.index')->with('success', 'Event berhasil diperbarui.');
    }

    public function destroy(Event $event)
    {
        $this->authorizeEventOwner($event);
        $event->delete();
        return redirect()->route('organizer.events.index')->with('success', 'Event berhasil dihapus.');
    }

    protected function authorizeEventOwner(Event $event)
    {
        $user = Auth::user();
        
        // Hanya user dengan organizer_id yang sama dengan event organizer_id yang boleh edit
        if (!$user->organizer_id || $event->organizer_id !== $user->organizer_id) {
            abort(403, 'Anda tidak memiliki akses untuk event ini.');
        }
    }
}
