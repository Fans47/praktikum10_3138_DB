<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Review;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_profile_shows_rating_history_and_reviews(): void
    {
        $category = Category::create([
            'name' => 'Seminar IT',
            'slug' => 'seminar-it',
        ]);

        $event = Event::create([
            'category_id' => $category->id,
            'title' => 'Laravel Summit',
            'description' => 'Deskripsi event',
            'date' => now()->subDay(3)->toDateTimeString(),
            'location' => 'Jakarta',
            'price' => 150000,
            'stock' => 20,
        ]);

        $transaction = Transaction::create([
            'event_id' => $event->id,
            'order_id' => 'TRX-PROFILE-1',
            'customer_name' => 'Rina',
            'customer_email' => 'rina@example.com',
            'customer_phone' => '0811222333',
            'total_price' => 155000,
            'status' => 'success',
        ]);

        Review::create([
            'event_id' => $event->id,
            'transaction_id' => $transaction->id,
            'customer_name' => 'Rina',
            'customer_email' => 'rina@example.com',
            'rating' => 5,
            'comment' => 'Sangat membantu dan profesional.',
        ]);

        $response = $this->get('/organizers/abp-productions');

        $response->assertStatus(200);
        $response->assertSee('Profil Penyelenggara');
        $response->assertSee('ABP Productions');
        $response->assertSee('5.0');
        $response->assertSee('Sangat membantu dan profesional.');
    }
}
