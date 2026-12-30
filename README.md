# meap

献立・レシピ・買い物リストを世帯単位で管理する Web アプリです。

| ディレクトリ | 内容 | デプロイ先 |
| --- | --- | --- |
| `client/` | フロントエンド（Next.js / React / TypeScript） | Vercel |
| `server/` | API（Laravel / PostgreSQL） | Railway |
| `docs/` | 運用手順・方針 | - |

## 環境構築（初回のみ）

### 必要なもの

- Node.js（対応バージョンは `client/package.json` の `engines` を参照）
- Docker Desktop
- WSL2（Windows の場合。Laravel Sail は PowerShell や Git Bash から直接は動きません）
- [mkcert](https://github.com/FiloSottile/mkcert)

### 1. 証明書の作成

フロントエンドとバックエンドの両方が、`certificates/` の証明書を使って HTTPS で動きます。

mkcert のインストール（[Chocolatey](https://chocolatey.org/install) を使用する場合）:

```powershell
choco install mkcert
```

ローカル認証局を登録し、リポジトリ直下で localhost 用の証明書を作成します。

```powershell
mkcert -install
mkdir certificates
cd certificates
mkcert localhost
```

### 2. フロントエンド

```powershell
cd client
npm install
copy .env.example .env.local
```

課金画面を使う場合は、`.env.local` の `NEXT_PUBLIC_SQUARE_*` に Square Sandbox の値を設定します。

### 3. バックエンド

以降の `server/` のコマンドは、Windows では WSL のターミナルで実行します。

```bash
cd server
cp .env.example .env
```

`.env` の次の項目を変更します。

- `APP_URL=https://localhost:8000`、`FRONTEND_URL=https://localhost:3000`（`.env.example` の値は `http` のため）
- `DB_HOST` / `DB_PORT` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` のコメントアウトを外す
- AI・Google ログイン・Square を使う場合は、それぞれのキーを設定する

依存パッケージをインストールし、コンテナを起動して初期化します。

```bash
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
    -e COMPOSER_PROCESS_TIMEOUT=0 composer:2 composer install --ignore-platform-reqs
bash docker-up.sh
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan storage:link
```

## 環境立ち上げ

### フロントエンド

```powershell
cd client
npm run dev
```

Next.js（ポート 3001）と SSL プロキシ（3000 → 3001）が同時に起動します。

### バックエンド

```bash
cd server
bash docker-up.sh     # 起動（完了後に主な URL を表示）
bash docker-down.sh   # 停止
```

### ローカルの URL

| 画面 | URL |
| --- | --- |
| フロントエンド | https://localhost:3000 |
| API | https://localhost:8000 |
| Swagger UI | https://localhost:8000/api/documentation |
| pgAdmin | https://localhost:8080 |
| Mailpit | http://localhost:8025 |

Swagger UI の定義は `./vendor/bin/sail artisan l5-swagger:generate` で生成します。今は生成に失敗します（[Swagger 定義書き換え計画](docs/Swagger定義書き換え計画.md) の完了まで）。

## 確認コマンド

```powershell
# client/
npm run lint
npx tsc --noEmit
```

```bash
# server/
./vendor/bin/sail test
```

## 環境変数の注意点

- **CORS:** API が許可するオリジンは `FRONTEND_URL` だけです（`server/config/cors.php`）。ローカルは `server/.env`、ステージングと本番は Railway の環境変数で、フロントエンドの URL を設定します。
- **`NEXT_PUBLIC_*`:** ビルド時に埋め込まれるため、Vercel で値を変えたら再デプロイが必要です。

## Railway

- **Start Command は設定しない**でください。設定すると `ENTRYPOINT` の `docker-entrypoint.sh` が実行されず、起動に失敗します。
- 本番のマイグレーションには、必ず次のコマンドを使います。

```bash
php artisan migrate --force --no-interaction
```

- 本番で `migrate:reset` / `migrate:refresh` / `migrate:fresh` は実行しません。
- `--seed` は原則使いません。必要な場合は対象の Seeder を限定します。

詳細は [Railway 本番マイグレーション手順](docs/Railway_本番マイグレーション手順.md) を参照してください。

## 課金（Square）

Webhook の受信先は環境ごとに異なります。

| 環境 | Square | Webhook |
| --- | --- | --- |
| ローカル | Sandbox | 受信しない（`SQUARE_WEBHOOK_*` は空にする）。申込とパック購入は API の応答で確認する |
| ステージング | Sandbox | `https://dev.api.meap-app.com/square/webhook` |
| 本番 | Production | `https://api.meap-app.com/square/webhook` |

ステージングと本番の Signature key と `SQUARE_WEBHOOK_NOTIFICATION_URL` は、Railway の環境変数に設定します。

## ドキュメント

- リリース・運用
  - [ステージングと本番公開の方針](docs/ステージングと本番公開_方針.md)
  - [Railway 本番マイグレーション手順](docs/Railway_本番マイグレーション手順.md)
  - [メンテナンス中画面の表示制御](docs/メンテナンス中画面_表示制御.md)
  - [通知運用ガイドライン](docs/通知運用ガイドライン.md)
- Square
  - [アカウント設定](docs/Square_アカウント設定_手順.md) / [Phase 0 チェックリスト](docs/Square_Phase0_チェックリスト.md)
  - [課金・Webhook 手順](docs/Square_課金_Webhook_手順.md)
  - [課金 E2E 手順](docs/Square_課金_E2E_手順.md)
  - [買い切りパック返金手順](docs/Square_買い切りパック返金_手順.md)
- 機能仕様
  - [レシピ公開機能 仕様書](server/docs/公開機能_仕様書.md)
