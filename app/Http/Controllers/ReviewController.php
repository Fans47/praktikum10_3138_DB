<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Transaction;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function showForm(string $orderId)
    {
        $categories = \App\Models\Category::all();
        $transaction = Transaction::with('event')->where('order_id', $orderId)->firstOrFail();

        if (strtolower($transaction->status) !== 'success') {
            return redirect()->route('home')->with('error', 'Review hanya bisa diberikan untuk transaksi yang sudah berhasil.');
        }

        if ($transaction->event && $transaction->event->date && now()->lt($transaction->event->date)) {
            return redirect()->route('home')->with('error', 'Review hanya bisa diberikan setelah acara selesai.');
        }

        if ($transaction->review) {
            return redirect()->route('home')->with('success', 'Anda sudah memberikan review untuk transaksi ini.');
        }

        return view('reviews.form', compact('transaction', 'categories'));
    }

    public function store(Request $request, string $orderId)
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $transaction = Transaction::with('event')->where('order_id', $orderId)->firstOrFail();

        if (strtolower($transaction->status) !== 'success') {
            return redirect()->route('home')->with('error', 'Review hanya bisa diberikan untuk transaksi yang sudah berhasil.');
        }

        if ($transaction->event && $transaction->event->date && now()->lt($transaction->event->date)) {
            return redirect()->route('home')->with('error', 'Review hanya bisa diberikan setelah acara selesai.');
        }

        if ($transaction->review) {
            return redirect()->route('home')->with('success', 'Anda sudah memberikan review untuk transaksi ini.');
        }

        Review::create([
            'event_id' => $transaction->event_id,
            'transaction_id' => $transaction->id,
            'customer_name' => $transaction->customer_name,
            'customer_email' => $transaction->customer_email,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return redirect()->route('events.show', $transaction->event_id)->with('success', 'Review Anda berhasil dikirim.');
    }
}
