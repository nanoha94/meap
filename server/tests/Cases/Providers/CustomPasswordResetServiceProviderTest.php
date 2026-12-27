<?php

use App\Custom\Auth\CustomPasswordBroker;
use App\Custom\Auth\CustomPasswordBrokerManager;

// ===== register() メソッドのテストケース =====

test('6-2-1: 【register】 パスワードブローカーの管理に CustomPasswordBrokerManager を使う', function () {
    expect(app('auth.password'))->toBeInstanceOf(CustomPasswordBrokerManager::class);
});

test('6-2-2: 【register】 パスワードブローカーに CustomPasswordBroker を使う', function () {
    expect(app('auth.password.broker'))->toBeInstanceOf(CustomPasswordBroker::class);
});
