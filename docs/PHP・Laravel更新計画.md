# PHP・Laravel 更新計画

PHP 8.3 / Laravel 11 を、PHP 8.5 / Laravel 13 まで更新する計画。1 セッションで 1 段階だけ進める。全段階が終わったら、`docs/ドメインモデル移行計画.md` に進む。

## 背景（2026-12-26 に調査）

- Laravel 11 は 2026-03-12 にセキュリティ修正が終了した。対応する PHP は 8.2〜8.4
- Laravel 12 のセキュリティ修正は 2027-02-24 まで。12 で止めず、13 まで上げる
- PHP のセキュリティ修正は、8.3 が 2027-12-31、8.4 が 2028-12-31、8.5 が 2029-12-31 まで

PHP と Laravel を同時に上げると、問題が起きたときに原因を切り分けにくいため、分けて上げる。

## 段階

| # | 内容 | 状態 |
|---|---|---|
| 1 | PHP 8.3 → 8.4（Laravel 11 のまま） | 完了（2026-12-27） |
| 2 | Laravel 11 → 12 | 完了（2026-12-28） |
| 3 | Laravel 12 → 13 | 完了（2026-12-29） |
| 4 | PHP 8.4 → 8.5 | 完了（2026-12-30） |

### 1. PHP 8.3 → 8.4

- `server/docker/8.3/Dockerfile.local` を元に、`server/docker/8.4/Dockerfile.local` を作る。`server/docker/8.4/Dockerfile` は別の構成なので、そのまま使わない
- `server/docker-compose.yml` の `laravel.test` を 8.4 に変える（`context` と、`php.ini` のマウント元・マウント先）
- `server/docker/production/Dockerfile` の `FROM` を 8.4 系に変える
- `server/composer.json` の `php` を、使うバージョンに合わせる

### 2. Laravel 11 → 12

- 公式のアップグレードガイドに沿って `server/composer.json` と `server/composer.lock` を更新する

### 3. Laravel 12 → 13

- 公式のアップグレードガイドに沿って更新する
- `pestphp/pest`、`laravel/sanctum`、`laravel/tinker`、`openai-php/laravel`、`darkaonline/l5-swagger` などが 13 に対応しているかを先に確認する

### 4. PHP 8.4 → 8.5

- 段階 1 と同じ箇所を 8.5 に変える。`server/docker/8.5/` はまだないため新しく作る
- 2026-12-26 時点の lock では、`nette/schema`、`nette/utils`、`brianium/paratest` が 8.4 までの対応。8.5 に対応する版へ更新する
- 本番 Dockerfile の `docker-php-ext-install` にある `opcache` が、8.5 でも指定が必要かを確認する

## 各段階の手順

1. 公式のアップグレードガイドとサポート期限を確認し直す
2. 更新前に全テストを実行し、結果を控える
3. 更新し、全テストを実行する。非推奨の警告も確認する
4. 本番用イメージをローカルでビルドし、起動を確認する
5. ステージングで、ログイン、レシピの保存と画像、AI 読み込み、課金（Square Sandbox）を確認する
6. ユーザーの確認を取ってから、本番に反映する
7. `CLAUDE.md` のバージョン表記と、上の表の状態を更新する

## 引き継ぎ

（段階を終えるたびに、次のセッションで必要なことを書く）

### 段階 1（2026-12-27 に本番まで反映）

結果:

- ローカルは PHP 8.4.28（Ubuntu の PPA）、本番用イメージは 8.4.29（`php:8.4.29-fpm-bookworm`）
- 全テストは更新前後とも 1231 件成功（6375 assertions）
- テスト実行時の非推奨は 0 件。構文チェックで出るのは、依存ライブラリの開発用コード（`apimatic/jsonmapper` の `tests/`、`hamcrest`）の 2 件だけ
- 本番用イメージは、ビルド、起動、空の DB へのマイグレーション、`/up` の応答を確認した
- `composer.lock` は `content-hash` と PHP の制約だけを変えた（パッケージの版は変えていない）
- `server/docker/8.4/php.ini` は 8.3 の内容に `opcache.jit = disable` を足したもの。指定がないと、Xdebug と競合して起動時に警告が出る

ステージングと本番:

- ステージングは 2026-12-27 に `fb96074` で確認した。PHP 8.4.29、依存の PHP 要件、拡張モジュール、マイグレーションの状態は問題なし
- ステージングの課金（Sandbox）は、スタンダードの申込が成功した。途中の失敗は、DB の顧客 ID と `SQUARE_PLAN_VARIATION_STANDARD` が現在の Square アカウントと合っていなかったためで、PHP の更新とは関係ない
- ステージングのログイン、レシピの保存と画像、AI 読み込みも確認した（2026-12-27、ステージングの確認は完了）
- 本番は 2026-12-27 に反映した。PHP 8.4.29、`Debug Mode` は OFF、マイグレーションはすべて適用済みで、ログイン、レシピの表示と保存に問題はなく、アプリのエラーも出ていない
- このブランチを取り込んだ環境では、`./vendor/bin/sail build laravel.test` でイメージを作り直す

次の段階で使うこと:

- 段階 2 は早めに着手する。2026-12-27 の `composer audit --locked --no-dev` では、21 パッケージに 153 件の勧告があった。そのうち `laravel/framework`（11.37.0）が 37 件で、すべて解消するには 12.77 以上か 13.46 以上が必要
- Square のエラー内容（`code`、`detail`）はアプリのログに残らない（`BillingService::squareHttpException`）。原因は Square Developer Console の API Logs で確認する。ログに残す修正は、この計画とは別の作業にする
- テスト中の非推奨は、Laravel が既定で無視する。確認するときは、コンテナに `LOG_DEPRECATIONS_WHILE_TESTING=true` と `LOG_DEPRECATIONS_CHANNEL=single` を渡して実行し、`storage/logs/laravel.log` を見る（ファイルがなければ 0 件）
- `server/docker/8.3/` は残している

### 段階 2（2026-12-28 に本番まで反映）

結果:

- `laravel/framework` を 11.37.0 から 12.78.0 にした。全パッケージを更新した。`composer.json` で変えた制約は `laravel/framework`（`^12.77`）、`openai-php/laravel`（`^0.22.0`）、`pestphp/pest-plugin-laravel`（`^3.2`）
- 全テストは更新前が 1231 件成功、更新後が 1232 件成功（6377 assertions）。増えた 1 件はパスワード再設定トークンの有効期限
- `composer audit --locked` の勧告は 0 件。廃止扱いのパッケージは `doctrine/annotations` の 1 件
- テスト中の非推奨は `SessionGuard.php:656` の 1 種類（5 件）。パスワードのないユーザー（ソーシャルログイン）で出るフレームワーク内の警告で、アプリ側では直していない
- 本番用イメージは、ビルド、起動、空の DB へのマイグレーション、`/up` の応答を確認した。Swagger の生成も確認した
- `HasUuids` が生成する ID は UUIDv7 になった（既定のまま採用）。以前の順序付き UUIDv4 より辞書順で前に並ぶため、ID の順を作成順として使わない

更新で直した不具合（下の 2 つは公式のアップグレードガイドに載っていない）:

- `CustomPasswordBrokerManager`: 有効期限を秒に変換して渡す。直さないと再設定リンクが 60 秒で失効する
- `ImageGroupBulkUploadRequest`: ファイルを入力値へ `merge` すると、アップロード失敗とみなされる（画像の一括アップロードがすべて 422）。入力値だけを `merge` する
- `lang/*/validation.php` の `email`: 配列のままだと、不正なメールアドレスで 500 になるため文字列にした

ステージングは 2026-12-28 に `2bf801e` を確認した。確認した項目は次のとおり。

- ログイン（メールとソーシャル）と、更新前からのログイン状態が続くこと
- パスワード再設定メールのリンク（発行から数分たってから使う）
- 登録やログインで不正なメールアドレスを入れたときのエラー表示
- レシピの保存、画像の一括アップロード、AI 読み込み（`openai-php/client` が 0.10 から 0.22 になった）
- 課金（Square Sandbox）

本番は 2026-12-28 に反映した（`main` の `33dfd99`、PR #31）。動作確認は完了した。

次の段階で使うこと:

- Laravel 12 のセキュリティ修正は 2027-02-24 まで。段階 3 はそれより前に終える
- `openai-php/laravel` 0.22 を含め、13 への対応は段階 3 の着手時に確認する
- 全テストは 10〜16 分かかる。Sail のコマンドが 10 分で打ち切られる環境では、バックグラウンドで実行する

ローカルで取り込むときの注意:

- `./vendor/bin/sail composer install` は、Windows 上のフォルダでは 600 秒の制限を超えることがある。`docker compose exec -u sail -e COMPOSER_PROCESS_TIMEOUT=0 laravel.test composer install` を使う
- 以前に root で入れた `vendor/` が残っていると権限エラーになる。root で `vendor/` を削除してから入れ直す

### 段階 3（2026-12-29 に本番まで反映）

結果:

- `laravel/framework` を 12.78.0 から 13.49.0 にした。`composer.json` で変えた制約は `laravel/framework`（`^13.46`）、`laravel/tinker`（`^3.0`）、`pestphp/pest`（`^4.4`）、`pestphp/pest-plugin-laravel`（`^4.1`）、`darkaonline/l5-swagger`（`^12.0.1`）
- Symfony のコンポーネントは 8 系、PHPUnit は 12 になった
- 更新後に公開された勧告に対応して、`egulias/email-validator` を 4.0.7、`league/commonmark` を 2.12.0 にした。`composer audit --locked` の勧告は 0 件
- 全テストは更新前が 1232 件成功、更新後が 1233 件成功（6380 assertions）。増えた 1 件は、直列化したキャッシュからのマスターデータ取得。非推奨の記録は 0 件
- `config/cache.php` に `serializable_classes => false` を追加した。キャッシュには配列とスカラー値だけを保存する（オブジェクトは復元できない）
- `config/session.php` に `serialization => 'php'` を明記した（動作は変わらない）
- CSRF のミドルウェアは `PreventRequestForgery` に置き換えた。同一オリジンのリクエストはトークンなしで通り、それ以外は従来どおりトークンを検査する
- 本番用イメージは、ビルド、起動、空の DB へのマイグレーション、`/up` の応答を確認した。CSRF は、トークンなしのログインが 419、トークンありが 401（誤ったパスワード）、署名のない Square Webhook が 403
- **Swagger 定義は生成できなくなった。** `l5-swagger` 12 は `@OA` コメントを読まない。対応は `docs/Swagger定義書き換え計画.md`

ステージングで確認すること:

- ログイン（メールとソーシャル）と、更新前からのログイン状態が続くこと
- パスワード再設定メール（件名と本文、リンク）
- レシピの保存、画像の一括アップロード、AI 読み込み
- マスターデータの表示（2 回目以降はキャッシュから返る）
- 課金（Square Sandbox）と Webhook

ステージングは 2026-12-29 に `b19dccd` を確認した。

- 動作確認は完了した
- Laravel 13.49.0 が動いていて、アプリのログにエラーと警告はない
- HTTP ログに 500 と 419 はない。Square Webhook は 200。パスワード再設定の呼び出しは、確認した範囲のログにない
- アプリのログは Railway のログに出ず、コンテナ内の `storage/logs/laravel.log` にある

本番は 2026-12-29 に反映した（`main` の `26d4bcf`、PR #32）。動作確認は完了した。

次の段階で使うこと:

- このブランチを取り込んだ環境では、`composer install` を実行する（手順は段階 2 の注意を参照）
- Laravel 13 のセキュリティ修正は 2028-03-17 まで
- Symfony が 8 系になった。段階 4 では、背景に挙げた 3 パッケージ以外も、PHP 8.5 への対応を確認し直す
- Sandbox の日次プランは `DAAYOIL3TAFD7AKEUYITGTQ4`（名前に `daily (test)` を付けた）。課金の翌日確認で使う

### 段階 4（2026-12-30 にローカルで確認）

結果:

- ローカルは PHP 8.5.13（Ubuntu の PPA）、本番用イメージは 8.5.14（`php:8.5.14-fpm-bookworm`）
- 全テストは更新前後とも 1233 件成功（6380 assertions）。テスト中の非推奨の記録は 0 件
- 本番用イメージの構文チェックで出る非推奨は、`apimatic/jsonmapper` の `tests/` の 1 件だけ
- 依存パッケージの版は変えていない。`composer.lock` は `content-hash` と PHP の制約だけが変わった
- 本番 Dockerfile の `docker-php-ext-install` から `opcache` を外した（8.5 は本体に組み込み）
- `config/database.php` の `PDO::MYSQL_ATTR_SSL_CA` は 8.5 で非推奨のため、`\Pdo\Mysql::ATTR_SSL_CA` にした
- `README.md` の初回セットアップの Composer イメージを `composer:2` にした（`php83-composer` は古く、`php85-composer` はない）
- 本番用イメージは、ビルド、起動、空の DB へのマイグレーション、`/up` の応答、拡張モジュールと OPcache を確認した

ステージングは 2026-12-30 に `938f76c` を確認した。

- 動作確認（ログイン、レシピの保存、画像の一括アップロード、AI 読み込み、課金と Webhook）は完了した
- PHP 8.5.14 が動いていて、`storage/logs/laravel.log` にエラーと警告はない

本番は 2026-12-30 に反映した（`main` の `7110705`、PR #33）。動作確認は完了した。これで全段階が終わった。

次の作業で使うこと:

- このブランチを取り込んだローカル環境では、イメージを作り直してコンテナを入れ替える（手順は下の注意を参照。Railway はデプロイ時に作り直すため、作業は不要）
- PHP 8.5 のセキュリティ修正は 2029-12-31 まで

ローカルで取り込むときの注意:

- `./vendor/bin/sail build laravel.test` でイメージを作り直してから、`./vendor/bin/sail up -d` でコンテナを入れ替える
- `server/docker/8.3/` と `server/docker/8.4/` は残している

## 参考

- [Laravel のサポート期限](https://laravel.com/docs/master/releases)
- [PHP のサポート期限](https://www.php.net/supported-versions.php)
