<?php

use App\Enums\GroupPlan;
use App\Models\Group;
use App\Services\BillingWebhookService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.square.webhook_signature_key' => 'test_signature_key',
        'services.square.webhook_notification_url' => 'https://example.com/square/webhook',
        'billing.subscription_plan_ids.standard' => 'pln_standard_test',
    ]);
});

function squareWebhookSignature(string $body): string
{
    $url = 'https://example.com/square/webhook';

    return base64_encode(hash_hmac('sha256', $url . $body, 'test_signature_key', true));
}

/** $signature が null のときは署名ヘッダを付けない */
function postSquareWebhook(string $body, ?string $signature)
{
    $server = ['CONTENT_TYPE' => 'application/json'];
    if ($signature !== null) {
        $server['HTTP_X_SQUARE_HMACSHA256_SIGNATURE'] = $signature;
    }

    return test()->call('POST', '/square/webhook', [], [], [], $server, $body);
}

function squareWebhookBody(string $type): string
{
    return json_encode(['type' => $type, 'event_id' => 'evt_test_1', 'data' => []]);
}

function expectNoSquareWebhookHandlerCalls(): void
{
    test()->mock(BillingWebhookService::class, function ($mock) {
        $mock->shouldNotReceive('handleInvoicePaymentMade');
        $mock->shouldNotReceive('handleSubscriptionUpdated');
        $mock->shouldNotReceive('handlePaymentUpdated');
    });
}

// ===== handle() メソッドのテストケース =====

test('3-17-1: 【Webhook受信】 invoice.payment_made は請求成功の処理を呼ぶ', function () {
    $this->mock(BillingWebhookService::class, function ($mock) {
        $mock->shouldReceive('handleInvoicePaymentMade')->once();
        $mock->shouldNotReceive('handleSubscriptionUpdated');
        $mock->shouldNotReceive('handlePaymentUpdated');
    });
    $body = squareWebhookBody('invoice.payment_made');

    postSquareWebhook($body, squareWebhookSignature($body))->assertStatus(200);
});

test('3-17-2: 【Webhook受信】 subscription.updated はサブスク同期の処理を呼ぶ', function () {
    $this->mock(BillingWebhookService::class, function ($mock) {
        $mock->shouldReceive('handleSubscriptionUpdated')->once();
        $mock->shouldNotReceive('handleInvoicePaymentMade');
        $mock->shouldNotReceive('handlePaymentUpdated');
    });
    $body = squareWebhookBody('subscription.updated');

    postSquareWebhook($body, squareWebhookSignature($body))->assertStatus(200);
});

test('3-17-3: 【Webhook受信】 payment.updated は支払い更新の処理を呼ぶ', function () {
    $this->mock(BillingWebhookService::class, function ($mock) {
        $mock->shouldReceive('handlePaymentUpdated')->once();
        $mock->shouldNotReceive('handleInvoicePaymentMade');
        $mock->shouldNotReceive('handleSubscriptionUpdated');
    });
    $body = squareWebhookBody('payment.updated');

    postSquareWebhook($body, squareWebhookSignature($body))->assertStatus(200);
});

test('3-17-4: 【Webhook受信】 未対応のイベントは何もせず 200 を返す', function () {
    expectNoSquareWebhookHandlerCalls();
    $body = squareWebhookBody('customer.created');

    postSquareWebhook($body, squareWebhookSignature($body))->assertStatus(200);
});

test('3-17-5: 【Webhook受信】 本文が JSON でなくても何もせず 200 を返す', function () {
    expectNoSquareWebhookHandlerCalls();
    $body = 'not-json';

    postSquareWebhook($body, squareWebhookSignature($body))->assertStatus(200);
});

test('3-17-6: 【Webhook受信】 メンテナンス中でも受信する', function () {
    // artisan down はローカル環境と storage/ を共有するため、テスト内だけで完結する cache ドライバを使う
    config([
        'app.maintenance.driver' => 'cache',
        'app.maintenance.store' => 'array',
    ]);
    app()->maintenanceMode()->activate([]);
    $this->mock(BillingWebhookService::class, function ($mock) {
        $mock->shouldReceive('handlePaymentUpdated')->once();
    });
    $body = squareWebhookBody('payment.updated');

    $this->get('/')->assertStatus(503);
    postSquareWebhook($body, squareWebhookSignature($body))->assertStatus(200);
});

test('3-17-7: 【Webhook受信】 subscription.updated で契約とプランを反映する', function () {
    $group = Group::factory()->create([
        'square_customer_id' => 'cus_test_123',
        'plan' => GroupPlan::FREE,
    ]);
    $body = json_encode([
        'type' => 'subscription.updated',
        'event_id' => 'evt_test_1',
        'data' => ['object' => ['subscription' => [
            'id' => 'sub_test_1',
            'customer_id' => 'cus_test_123',
            'status' => 'ACTIVE',
            'plan_variation_id' => 'pln_standard_test',
            'charged_through_date' => now()->addDays(30)->format('Y-m-d'),
        ]]],
    ]);

    postSquareWebhook($body, squareWebhookSignature($body))->assertStatus(200);

    $this->assertDatabaseHas('subscriptions', [
        'group_id' => $group->id,
        'square_subscription_id' => 'sub_test_1',
        'status' => 'active',
    ]);
    expect($group->refresh()->plan)->toBe(GroupPlan::STANDARD);
});

test('3-17-8: 【Webhook受信】 署名ヘッダがなければ 403', function () {
    expectNoSquareWebhookHandlerCalls();

    postSquareWebhook(squareWebhookBody('payment.updated'), null)->assertStatus(403);
});

test('3-17-9: 【Webhook受信】 署名が一致しなければ 403', function () {
    expectNoSquareWebhookHandlerCalls();

    postSquareWebhook(squareWebhookBody('payment.updated'), 'invalid-signature')->assertStatus(403);
});

test('3-17-10: 【Webhook受信】 本文が改ざんされていれば 403', function () {
    expectNoSquareWebhookHandlerCalls();
    $signature = squareWebhookSignature(squareWebhookBody('payment.updated'));

    postSquareWebhook(squareWebhookBody('subscription.updated'), $signature)->assertStatus(403);
});

test('3-17-11: 【Webhook受信】 通知 URL が署名時と異なれば 403', function () {
    expectNoSquareWebhookHandlerCalls();
    config(['services.square.webhook_notification_url' => 'https://other.example.com/square/webhook']);
    $body = squareWebhookBody('payment.updated');

    postSquareWebhook($body, squareWebhookSignature($body))->assertStatus(403);
});

test('3-17-12: 【Webhook受信】 署名キーが未設定なら 403', function () {
    expectNoSquareWebhookHandlerCalls();
    config(['services.square.webhook_signature_key' => '']);
    $body = squareWebhookBody('payment.updated');

    postSquareWebhook($body, squareWebhookSignature($body))->assertStatus(403);
});

test('3-17-13: 【Webhook受信】 通知 URL が未設定なら 403', function () {
    expectNoSquareWebhookHandlerCalls();
    config(['services.square.webhook_notification_url' => '']);
    $body = squareWebhookBody('payment.updated');

    postSquareWebhook($body, squareWebhookSignature($body))->assertStatus(403);
});

test('3-17-14: 【Webhook受信】 処理が例外を投げたら 500 を返す', function () {
    $this->mock(BillingWebhookService::class, function ($mock) {
        $mock->shouldReceive('handlePaymentUpdated')->once()->andThrow(new \Exception('Database connection failed'));
    });
    $body = squareWebhookBody('payment.updated');

    postSquareWebhook($body, squareWebhookSignature($body))->assertStatus(500);
});
