<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Review;
use App\Models\Organizer;
use Illuminate\Http\Request;

class OrganizerProfileController extends Controller
{
    public function show(string $slug)
    {
        // Cari organizer berdasarkan slug
        $organizer = Organizer::where('slug', $slug)->firstOrFail();
        
        // Hanya tampilkan organizer yang active
        if ($organizer->status !== 'active') {
            abort(404, 'Organizer tidak ditemukan atau sedang tidak aktif.');
        }
        
        $categories = \App\Models\Category::all();

        // Get events dari organizer ini
        $events = Event::where('organizer_id', $organizer->id)
            ->with(['reviews' => function ($query) {
                $query->latest();
            }])
            ->get();

        // Get reviews dari organizer ini
        $allReviews = Review::whereHas('transaction', function ($query) use ($organizer) {
            $query->where('organizer_id', $organizer->id);
        })->with('event')->latest()->get();
        
        $averageRating = $allReviews->isNotEmpty() ? round($allReviews->avg('rating'), 1) : 0;
        $reviewCount = $allReviews->count();

        return view('organizers.profile', compact('organizer', 'categories', 'events', 'allReviews', 'averageRating', 'reviewCount', 'slug'));
    }
}
