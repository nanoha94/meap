<?php

use App\Custom\Auth\CustomPasswordBroker;
use App\Custom\Auth\CustomPasswordBrokerManager;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ===== register() メソッドのテストケース =====

test('6-2-1: 【register】 パスワードブローカーの管理に CustomPasswordBrokerManager を使う', function () {
    expect(app('auth.password'))->toBeInstanceOf(CustomPasswordBrokerManager::class);
});

test('6-2-2: 【register】 パスワードブローカーに CustomPasswordBroker を使う', function () {
    expect(app('auth.password.broker'))->toBeInstanceOf(CustomPasswordBroker::class);
});

test('6-2-3: 【register】 再設定トークンは設定した有効期限（分）まで有効', function () {
    config(['auth.passwords.users.expire' => 60]);
    $user = User::factory()->create();
    $broker = app('auth.password.broker');
    $token = $broker->createToken($user);

    $this->travel(59)->minutes();
    expect($broker->tokenExists($user, $token))->toBeTrue();

    $this->travel(2)->minutes();
    expect($broker->tokenExists($user, $token))->toBeFalse();
});
