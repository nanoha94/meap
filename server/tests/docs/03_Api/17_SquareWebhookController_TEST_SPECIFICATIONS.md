# SquareWebhookController テストケース詳細仕様

## 概要

Square Webhook の受信口（`POST /square/webhook`）のテスト。署名検証と、イベント種別ごとの処理の振り分けを検証する。各イベントの処理内容は `BillingWebhookService` の仕様で扱う。

## テスト方針

- 署名は `base64_encode(hash_hmac('sha256', 通知URL . 本文, キー, true))` で作る。キーと URL は `beforeEach` で固定する
- 振り分けの確認では `BillingWebhookService` をモックする（3-17-7 はモックしない）
- メンテナンス中の確認は `artisan down` を使わず、`cache` ドライバと `array` ストアに切り替える
- CSRF の除外は、テスト実行中は CSRF 検証が無効になるため対象外

## テストケース一覧表

| ID | テスト名 | 種別 | 入力条件 | 期待される出力 | 該当メソッド |
|----|----------|------|----------|----------------|--------------|
| 3-17-1 | 【Webhook受信】 invoice.payment_made は請求成功の処理を呼ぶ | 正常系 | 署名が正しい | HTTP 200、`handleInvoicePaymentMade()` を 1 回呼ぶ | `SquareWebhookController::handle()` |
| 3-17-2 | 【Webhook受信】 subscription.updated はサブスク同期の処理を呼ぶ | 正常系 | 署名が正しい | HTTP 200、`handleSubscriptionUpdated()` を 1 回呼ぶ | `SquareWebhookController::handle()` |
| 3-17-3 | 【Webhook受信】 payment.updated は支払い更新の処理を呼ぶ | 正常系 | 署名が正しい | HTTP 200、`handlePaymentUpdated()` を 1 回呼ぶ | `SquareWebhookController::handle()` |
| 3-17-4 | 【Webhook受信】 未対応のイベントは何もせず 200 を返す | 正常系 | `type=customer.created` | HTTP 200、ハンドラを呼ばない | `SquareWebhookController::handle()` |
| 3-17-5 | 【Webhook受信】 本文が JSON でなくても何もせず 200 を返す | 正常系 | 本文が `not-json`、署名は正しい | HTTP 200、ハンドラを呼ばない | `SquareWebhookController::handle()` |
| 3-17-6 | 【Webhook受信】 メンテナンス中でも受信する | 正常系 | メンテナンスモード | `GET /` は 503、Webhook は HTTP 200 | `SquareWebhookController::handle()` |
| 3-17-7 | 【Webhook受信】 subscription.updated で契約とプランを反映する | 正常系 | モックなし。顧客 ID が一致する Group、`status=ACTIVE` | HTTP 200、`subscriptions` が保存され `plan` が STANDARD | `SquareWebhookController::handle()` |
| 3-17-8 | 【Webhook受信】 署名ヘッダがなければ 403 | 異常系 | 署名ヘッダなし | HTTP 403、ハンドラを呼ばない | `SquareWebhookController::handle()` |
| 3-17-9 | 【Webhook受信】 署名が一致しなければ 403 | 異常系 | 署名が不正な文字列 | HTTP 403、ハンドラを呼ばない | `SquareWebhookController::handle()` |
| 3-17-10 | 【Webhook受信】 本文が改ざんされていれば 403 | 異常系 | 署名した本文と送信する本文が異なる | HTTP 403、ハンドラを呼ばない | `SquareWebhookController::handle()` |
| 3-17-11 | 【Webhook受信】 通知 URL が署名時と異なれば 403 | 異常系 | 設定の通知 URL が署名時と異なる | HTTP 403、ハンドラを呼ばない | `SquareWebhookController::handle()` |
| 3-17-12 | 【Webhook受信】 署名キーが未設定なら 403 | 異常系 | 署名キーが空 | HTTP 403、ハンドラを呼ばない | `SquareWebhookController::handle()` |
| 3-17-13 | 【Webhook受信】 通知 URL が未設定なら 403 | 異常系 | 通知 URL が空 | HTTP 403、ハンドラを呼ばない | `SquareWebhookController::handle()` |
| 3-17-14 | 【Webhook受信】 処理が例外を投げたら 500 を返す | 異常系 | ハンドラが例外を投げる | HTTP 500（Square が再送する） | `SquareWebhookController::handle()` |

## テスト実行方法

### Sail 環境での実行

```bash
cd server
./vendor/bin/sail test tests/Cases/Api/SquareWebhookControllerTest.php --stop-on-failure
```
