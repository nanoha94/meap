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
| 1 | PHP 8.3 → 8.4（Laravel 11 のまま） | 未着手 |
| 2 | Laravel 11 → 12 | 未着手 |
| 3 | Laravel 12 → 13 | 未着手 |
| 4 | PHP 8.4 → 8.5 | 未着手 |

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

## 参考

- [Laravel のサポート期限](https://laravel.com/docs/master/releases)
- [PHP のサポート期限](https://www.php.net/supported-versions.php)
