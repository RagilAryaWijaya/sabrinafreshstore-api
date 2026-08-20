<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_and_read_products(): void
    {
        $this->seed();

        $response = $this->postJson('/api/register', [
            'name' => 'Pelanggan',
            'email' => 'pelanggan@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertCreated()->assertJsonStructure(['token', 'user']);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(20, 'data');
    }

    public function test_midtrans_notification_requires_valid_signature(): void
    {
        config(['services.midtrans.server_key' => 'sandbox-secret']);
        $user = \App\Models\User::factory()->create();
        $order = \App\Models\Order::create(['user_id'=>$user->id, 'code'=>'SFF-TEST123', 'subtotal'=>10000, 'shipping_cost'=>0, 'total'=>10000, 'shipping_address'=>'Jakarta']);
        $payload = ['order_id'=>$order->code, 'status_code'=>'200', 'gross_amount'=>'10000.00', 'transaction_status'=>'settlement'];

        $this->postJson('/api/midtrans/notification', $payload + ['signature_key'=>'palsu'])->assertForbidden();

        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'sandbox-secret');
        $this->postJson('/api/midtrans/notification', $payload)->assertOk();
        $this->assertDatabaseHas('orders', ['id'=>$order->id, 'payment_status'=>'paid', 'status'=>'paid']);
    }
}
