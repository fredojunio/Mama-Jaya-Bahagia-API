<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;
use Tests\TestCase;

class MarketingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Passport::actingAs(User::first());
    }

    public function test_marketing_list_is_available(): void
    {
        $response = $this->getJson('/api/admin/marketing')->assertOk();

        $this->assertSame(config('marketing.names'), $response->json('data.results'));
    }

    public function test_kiriman_transaction_requires_a_valid_marketing(): void
    {
        $customerId = $this->makeCustomer('Kiriman');

        $this->postJson('/api/admin/transaction', $this->payload($customerId))
            ->assertStatus(422)
            ->assertJsonValidationErrors('marketing');

        $this->postJson(
            '/api/admin/transaction',
            $this->payload($customerId, ['marketing' => 'Tidak Ada'])
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors('marketing');
    }

    public function test_kiriman_transaction_stores_marketing(): void
    {
        $customerId = $this->makeCustomer('Kiriman');

        $response = $this->postJson(
            '/api/admin/transaction',
            $this->payload($customerId, ['marketing' => 'Syarif'])
        )->assertOk();

        $transactionId = $response->json('data.results.id');

        $this->assertSame('Syarif', $response->json('data.results.marketing'));
        $this->assertSame(
            'Syarif',
            DB::table('transactions')->where('id', $transactionId)->value('marketing')
        );
    }

    public function test_non_kiriman_transaction_ignores_marketing(): void
    {
        $customerId = $this->makeCustomer('Biasa');

        $response = $this->postJson(
            '/api/admin/transaction',
            $this->payload($customerId, ['marketing' => 'Syarif'])
        )->assertOk();

        $this->assertNull($response->json('data.results.marketing'));
    }

    public function test_kiriman_revision_requires_marketing(): void
    {
        $customerId = $this->makeCustomer('Kiriman');
        $transactionId = $this->makeTransaction($customerId, 'Syarif');

        $this->patchJson("/api/admin/transaction/{$transactionId}", [
            'new_transaction' => [
                'customer_id' => $customerId,
                'rits' => [],
            ],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('new_transaction.marketing');
    }

    public function test_kiriman_revision_updates_marketing(): void
    {
        $customerId = $this->makeCustomer('Kiriman');
        $transactionId = $this->makeTransaction($customerId, 'Syarif');

        $this->patchJson("/api/admin/transaction/{$transactionId}", [
            'new_transaction' => [
                'customer_id' => $customerId,
                'marketing' => 'Dwi',
                'tb' => 0,
                'tw' => 0,
                'thr' => 0,
                'sack' => 0,
                'sack_free' => 0,
                'other' => 0,
                'item_prices' => 0,
                'discount' => 0,
                'ongkir' => 0,
                'total_price' => 0,
                'rits' => [],
            ],
        ])->assertOk();

        $this->assertSame(
            'Dwi',
            DB::table('transactions')->where('id', $transactionId)->value('marketing')
        );
    }

    private function payload(int $customerId, array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $customerId,
            'date' => now()->toDateString(),
            'tb' => 0,
            'tw' => 0,
            'thr' => 0,
            'sack' => 0,
            'sack_free' => 0,
            'other' => 0,
            'discount' => 0,
            'ongkir' => 0,
            'item_prices' => 0,
            'total_price' => 0,
            'rits' => [],
        ], $overrides);
    }

    private function makeCustomer(string $type): int
    {
        return DB::table('customers')->insertGetId([
            'nik' => 'TEST-MKT-' . uniqid(),
            'name' => 'TEST MARKETING',
            'nickname' => 'TEST MKT',
            'address' => 'TEST',
            'birthdate' => '2000-01-01',
            'type' => $type,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeTransaction(int $customerId, string $marketing): int
    {
        return DB::table('transactions')->insertGetId([
            'daily_id' => 99991,
            'type' => 'Kiriman',
            'marketing' => $marketing,
            'customer_id' => $customerId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
