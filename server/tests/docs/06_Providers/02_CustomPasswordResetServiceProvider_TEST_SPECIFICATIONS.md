# CustomPasswordResetServiceProvider テストケース詳細仕様

## 概要

パスワード再設定で、独自のブローカー実装が使われることを検証する。

## テストケース一覧表

| ID | テスト名 | 種別 | 入力条件 | 期待される出力 | 該当メソッド |
|----|----------|------|----------|----------------|--------------|
| 6-2-1 | 【register】 パスワードブローカーの管理に CustomPasswordBrokerManager を使う | 正常系 | `auth.password` を解決する | `CustomPasswordBrokerManager` | `CustomPasswordResetServiceProvider::register()` |
| 6-2-2 | 【register】 パスワードブローカーに CustomPasswordBroker を使う | 正常系 | `auth.password.broker` を解決する | `CustomPasswordBroker` | `CustomPasswordResetServiceProvider::register()` |

## テスト実行方法

### Sail 環境での実行

```bash
cd server
./vendor/bin/sail test tests/Cases/Providers/CustomPasswordResetServiceProviderTest.php --stop-on-failure
```
