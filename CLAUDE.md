# meap

献立・レシピ・買い物リストを世帯（Group）単位で管理する Web アプリ。AI によるレシピ読み込みと Square 課金がある。

- `client/`: Next.js 16（App Router）/ React 19 / TypeScript / Tailwind CSS 3。Vercel にデプロイ
- `server/`: Laravel 11 / PHP 8.3 / PostgreSQL の JSON API。Railway にデプロイ

`client/README.md` と `server/README.md` はフレームワーク付属のままなので参考にしない。環境構築は `README.md` を参照。

## コマンド

client（`client/` で実行）:

```bash
npm run dev        # https://localhost:3000（SSL プロキシも同時に起動する）
npm run lint
npx tsc --noEmit   # 型チェック
npm run build
```

client に自動テストはない。変更後は lint と型チェックを通す。

整形は `client/.prettierrc.json` の Prettier に合わせる。`client/src` の `.ts` / `.tsx` は、Edit / Write の後に hook が自動で整形する。

server（`server/` で実行）:

```bash
bash docker-up.sh     # コンテナの起動
bash docker-down.sh   # コンテナの停止
./vendor/bin/sail test tests/Cases/Api/RecipeControllerTest.php
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan l5-swagger:generate   # Swagger 定義を変更したとき
```

Sail は Git Bash や PowerShell から直接は動かない。Windows では WSL 経由で実行する:

```powershell
wsl -d Ubuntu -- bash -c 'cd "/mnt/c/<リポジトリ>/server" && ./vendor/bin/sail test'
```

`wsl --cd` に Windows のパスを渡すと別の Compose プロジェクトになるため、`/mnt/c/...` に `cd` する。

## client の構成

- `src/app/`: ルーティングとデータ取得。`page.tsx` が SSR で取得し、`src/views/` の画面コンポーネントに渡す
- `src/views/`: 画面コンポーネント。`src/pages/` は Next.js の Pages Router がルートとして扱うため、この名前のフォルダは作らない
- `src/models/<ドメイン>/`: ドメインごとの hooks（API 呼び出し・フォーム・store）、components、utils
- `src/components/`, `src/hooks/`, `src/stores/`: ドメインをまたぐ共通部品
- API 呼び出し: サーバーコンポーネントは `src/lib/apiClient.ts` の `fetchData`、クライアント側は `src/lib/axios.ts` を使う
- ルートグループを追加するときは、レイアウトに `redirectIfServiceUnavailable` を入れる（API の 503 でメンテナンス画面へ移すため）
- 外部のスクリプト・画像・接続先を追加するときは、`next.config.js` の CSP にも追加する

## server の構成

- 処理の流れ: `routes/api.php` → FormRequest → `Http/Controllers/Api/`（`ApiController` を継承）→ `Services/`
- API のパスに `/api` プレフィックスは付かない（`bootstrap/app.php` の `apiPrefix: ''`）
- Controller の処理は `executeWithExceptionHandling()` で包み、`ApiResponse` トレイトのメソッドで `success` / `message` / `data` の形式を返す
- 業務ロジックは Service に置く。データは Group に属するため、必ずユーザーの Group を起点に取得・更新する
- ユーザー向けの文言は `lang/` に置き、`__()` で参照する

## 変更に合わせて直すもの

作業を終える前にこの表を確認し、該当するものを同じ作業の中で直す。直さないと判断した場合は、その理由を報告する。

| 変更したもの | 合わせて直すもの |
|---|---|
| server の処理を追加・変更 | `server/tests/Cases/` のテストと `server/tests/docs/` の仕様書 |
| ユーザー向けの文言（エラー、操作名、属性名） | `server/lang/ja/` と `server/lang/en/` の両方 |
| API のリクエスト・レスポンス | Swagger 定義（`server/app/Swagger/`）と client の型（`client/src/types/api/`） |
| 環境変数 | `server/.env.example` または `client/.env.example`、`README.md` |
| DB のテーブル・カラム | `server/docs/er.puml` |
| 運用手順に関わる挙動（課金、公開、メンテナンス、通知） | `docs/` の該当する手順書 |
| コマンド、フォルダ構成、開発上の決まり | `CLAUDE.md`、`.claude/rules/` |

## 注意事項

- 本番環境に変更を加える操作は、実行する前に、対象と内容を伝えてユーザーの確認を取る。対象は `main` への push とマージ、Railway / Vercel の操作、本番 DB、Square Production、DNS、環境変数で、ダッシュボードやブラウザからの操作も含む。一度の確認は、その操作にだけ有効
- 本番で `migrate:fresh` / `migrate:refresh` / `migrate:reset` を実行しない。手順は `docs/Railway_本番マイグレーション手順.md`
- Railway の Start Command は設定しない（`docker-entrypoint.sh` が実行されなくなる）
- `NEXT_PUBLIC_*` はビルド時に埋め込まれる。値を変えたら再デプロイが必要
- `.env` や `certificates/` の中身をコミット・出力しない

運用手順（Square、ステージングと本番公開、メンテナンス表示、通知）は `docs/` にある。該当する作業の前に読む。
