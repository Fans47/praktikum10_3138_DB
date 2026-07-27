<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Review;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_submit_review_for_completed_event(): void
    {
        $category = Category::create([
            'name' => 'Seminar IT',
            'slug' => 'seminar-it',
        ]);

        $event = Event::create([
            'category_id' => $category->id,
            'title' => 'Workshop Laravel',
            'description' => 'Deskripsi event',
            'date' => now()->subDay(2)->toDateTimeString(),
            'location' => 'Yogyakarta',
            'price' => 100000,
            'stock' => 50,
        ]);

        $transaction = Transaction::create([
            'event_id' => $event->id,
            'order_id' => 'TRX-TEST-1',
            'customer_name' => 'Budi',
            'customer_email' => 'budi@example.com',
            'customer_phone' => '08123456789',
            'total_price' => 105000,
            'status' => 'success',
        ]);

        $response = $this->get('/reviews/' . $transaction->order_id);
        $response->assertStatus(200);
        $response->assertSee('Beri Rating');
        $response->assertSee('Review');

        $response = $this->post('/reviews/' . $transaction->order_id, [
            'rating' => 5,
            'comment' => 'Acara sangat menarik dan informatif.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('reviews', [
            'transaction_id' => $transaction->id,
            'event_id' => $event->id,
            'rating' => 5,
        ]);
    }

    public function test_event_detail_displays_rating_summary_and_reviews(): void
    {
        $category = Category::create([
            'name' => 'Workshop',
            'slug' => 'workshop',
        ]);

        $event = Event::create([
            'category_id' => $category->id,
            'title' => 'Hackathon UI',
            'description' => 'Deskripsi event',
            'date' => now()->subDay(2)->toDateTimeString(),
            'location' => 'Bandung',
            'price' => 120000,
            'stock' => 30,
        ]);

        $transactionOne = Transaction::create([
            'event_id' => $event->id,
            'order_id' => 'TRX-TEST-2',
            'customer_name' => 'Sari',
            'customer_email' => 'sari@example.com',
            'customer_phone' => '08111111111',
            'total_price' => 125000,
            'status' => 'success',
        ]);

        $transactionTwo = Transaction::create([
            'event_id' => $event->id,
            'order_id' => 'TRX-TEST-3',
            'customer_name' => 'Dika',
            'customer_email' => 'dika@example.com',
            'customer_phone' => '08222222222',
            'total_price' => 125000,
            'status' => 'success',
        ]);

        Review::create([
            'event_id' => $event->id,
            'transaction_id' => $transactionOne->id,
            'customer_name' => 'Sari',
            'customer_email' => 'sari@example.com',
            'rating' => 5,
            'comment' => 'Sangat puas.',
        ]);

        Review::create([
            'event_id' => $event->id,
            'transaction_id' => $transactionTwo->id,
            'customer_name' => 'Dika',
            'customer_email' => 'dika@example.com',
            'rating' => 4,
            'comment' => 'Layanan baik.',
        ]);

        $response = $this->get('/events/' . $event->id);
        $response->assertStatus(200);
        $response->assertSee('4.5');
        $response->assertSee('2 ulasan');
        $response->assertSee('Sangat puas.');
    }
}
