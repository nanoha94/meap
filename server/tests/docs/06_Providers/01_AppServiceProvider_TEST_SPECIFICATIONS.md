# AppServiceProvider テストケース詳細仕様

## 概要

`AppServiceProvider` のバインド定義（`register()`）と、URL・パスワード再設定リンク・課金のレート制限（`boot()`）を検証する。AI のレート制限は `AiRecipeController`、パスワード規則は `RegisteredUserController` / `NewPasswordController` のテストで扱う。

## テスト方針

- 外部 API は呼ばない。クラスの解決だけを確認する
- 課金のレート制限は、登録されたリミッタを直接呼んで確認する

## テストケース一覧表

| ID | テスト名 | 種別 | 入力条件 | 期待される出力 | 該当メソッド |
|----|----------|------|----------|----------------|--------------|
| 6-1-1 | 【register】 OCR 設定が openai なら OpenAiRecipeOcr を使う | 正常系 | `services.ai.ocr_provider=openai` | `OpenAiRecipeOcr` | `AppServiceProvider::register()` |
| 6-1-2 | 【register】 OCR 設定が google なら GoogleVisionRecipeOcr を使う | 正常系 | `services.ai.ocr_provider=google` | `GoogleVisionRecipeOcr` | `AppServiceProvider::register()` |
| 6-1-3 | 【register】 レシピ解析に OpenAiRecipeParser を使う | 正常系 | 通常の設定 | `OpenAiRecipeParser` | `AppServiceProvider::register()` |
| 6-1-4 | 【register】 SquareBillingClient は同じインスタンスを返す | 正常系 | 2 回解決する | 同一インスタンス | `AppServiceProvider::register()` |
| 6-1-5 | 【register】 未対応の OCR 設定は InvalidArgumentException | 異常系 | `services.ai.ocr_provider=unknown` | `register()` が `InvalidArgumentException` | `AppServiceProvider::register()` |
| 6-1-6 | 【boot】 生成する URL は app.url のホストで https になる | 正常系 | `app.url=http://api.example.test` | `https://api.example.test/...` | `AppServiceProvider::boot()` |
| 6-1-7 | 【boot】 パスワード再設定メールのリンクはフロントエンドを指す | 正常系 | `app.frontend_url` を指定、`+` を含むメールアドレス | `{frontend_url}/password/reset/{token}?email={URL エンコードした email}` | `AppServiceProvider::boot()` |
| 6-1-8 | 【boot】 課金のレート制限はユーザーごとに設定値の回数 | 正常系 | 認証済み、上限を 2 に設定 | 上限 2、キーはユーザー ID | `AppServiceProvider::boot()` |
| 6-1-9 | 【boot】 未認証の課金のレート制限は IP ごと | 正常系 | 未認証 | キーは IP アドレス | `AppServiceProvider::boot()` |
| 6-1-10 | 【boot】 課金のレート制限を超えたら 429 を返す | 異常系 | 上限超過時の応答を呼ぶ | HTTP 429、`error_type=billing_rate_limit_exceeded` | `AppServiceProvider::boot()` |

## テスト実行方法

### Sail 環境での実行

```bash
cd server
./vendor/bin/sail test tests/Cases/Providers/AppServiceProviderTest.php --stop-on-failure
```
