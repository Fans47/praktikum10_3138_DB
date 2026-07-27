<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Transaction;
use Illuminate\Http\Request;

class EventController extends Controller
{
    function index(){
    
    }

    public function show(\App\Models\Event $event)
    {
        $categories = \App\Models\Category::all();
        $event->load(['category', 'reviews' => function ($query) {
            $query->latest();
        }]);

        $reviews = $event->reviews;
        $averageRating = $reviews->isNotEmpty() ? round($reviews->avg('rating'), 1) : 0;
        $reviewCount = $reviews->count();

        $reviewableTransaction = null;
        if (auth()->check() && $event->date && $event->date->lte(now())) {
            $reviewableTransaction = Transaction::where('event_id', $event->id)
                ->where('customer_email', auth()->user()->email)
                ->where('status', 'success')
                ->whereDoesntHave('review')
                ->latest()
                ->first();
        }

        return view('event-detail', compact('categories', 'event', 'averageRating', 'reviewCount', 'reviews', 'reviewableTransaction'));
    }
    

    function checkout(){
        return view('checkout');
    }

    function ticket(){
        return view('ticket');
    }
}
