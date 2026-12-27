<?php

use App\Interfaces\AiRecipeParserInterface;
use App\Interfaces\RecipeOcrInterface;
use App\Models\User;
use App\Notifications\Auth\CustomResetPasswordNotification;
use App\Providers\AppServiceProvider;
use App\Services\Ai\GoogleVisionRecipeOcr;
use App\Services\Ai\OpenAiRecipeOcr;
use App\Services\Ai\OpenAiRecipeParser;
use App\Services\SquareBillingClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

function registerAppServiceProviderWithOcr(string $ocrProvider): void
{
    config(['services.ai.ocr_provider' => $ocrProvider]);

    (new AppServiceProvider(app()))->register();
}

function billingRateLimitFor(?User $user)
{
    $request = Request::create('/billing/card', 'POST', server: ['REMOTE_ADDR' => '203.0.113.10']);
    $request->setUserResolver(fn () => $user);

    return [RateLimiter::limiter('billing')($request), $request];
}

// ===== register() メソッドのテストケース =====

test('6-1-1: 【register】 OCR 設定が openai なら OpenAiRecipeOcr を使う', function () {
    registerAppServiceProviderWithOcr('openai');

    expect(app(RecipeOcrInterface::class))->toBeInstanceOf(OpenAiRecipeOcr::class);
});

test('6-1-2: 【register】 OCR 設定が google なら GoogleVisionRecipeOcr を使う', function () {
    registerAppServiceProviderWithOcr('google');

    expect(app(RecipeOcrInterface::class))->toBeInstanceOf(GoogleVisionRecipeOcr::class);
});

test('6-1-3: 【register】 レシピ解析に OpenAiRecipeParser を使う', function () {
    registerAppServiceProviderWithOcr('openai');

    expect(app(AiRecipeParserInterface::class))->toBeInstanceOf(OpenAiRecipeParser::class);
});

test('6-1-4: 【register】 SquareBillingClient は同じインスタンスを返す', function () {
    registerAppServiceProviderWithOcr('openai');

    expect(app(SquareBillingClient::class))->toBe(app(SquareBillingClient::class));
});

test('6-1-5: 【register】 未対応の OCR 設定は InvalidArgumentException', function () {
    expect(fn () => registerAppServiceProviderWithOcr('unknown'))
        ->toThrow(InvalidArgumentException::class, 'Unsupported AI OCR provider: unknown');
});

// ===== boot() メソッドのテストケース =====

test('6-1-6: 【boot】 生成する URL は app.url のホストで https になる', function () {
    config(['app.url' => 'http://api.example.test']);

    (new AppServiceProvider(app()))->boot();

    expect(url('/recipes'))->toBe('https://api.example.test/recipes');
});

test('6-1-7: 【boot】 パスワード再設定メールのリンクはフロントエンドを指す', function () {
    config(['app.frontend_url' => 'https://front.example.test']);
    $user = User::factory()->make(['email' => 'taro+meap@example.com']);

    $mail = (new CustomResetPasswordNotification('reset-token'))->toMail($user);

    expect($mail->actionUrl)
        ->toBe('https://front.example.test/password/reset/reset-token?email=taro%2Bmeap%40example.com');
});

test('6-1-8: 【boot】 課金のレート制限はユーザーごとに設定値の回数', function () {
    config(['billing.rate_limit_per_minute' => 2]);
    $user = (new User())->forceFill(['id' => 'user-1']);

    [$limit] = billingRateLimitFor($user);

    expect($limit->maxAttempts)->toBe(2);
    expect($limit->key)->toBe('user-1');
});

test('6-1-9: 【boot】 未認証の課金のレート制限は IP ごと', function () {
    [$limit] = billingRateLimitFor(null);

    expect($limit->key)->toBe('203.0.113.10');
});

test('6-1-10: 【boot】 課金のレート制限を超えたら 429 を返す', function () {
    [$limit, $request] = billingRateLimitFor(null);

    $response = ($limit->responseCallback)($request, []);

    expect($response->getStatusCode())->toBe(429);
    expect($response->getData(true))->toMatchArray([
        'success' => false,
        'message' => '短時間で複数回リクエストしているので、課金操作を一時停止しています。時間をおいて試してください。',
        'error_type' => 'billing_rate_limit_exceeded',
    ]);
});
