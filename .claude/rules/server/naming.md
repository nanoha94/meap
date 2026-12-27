---
paths:
  - "server/**/*.php"
---

# Server 命名規約

## `resolve` を使わない

`resolve` は依存解決・値の導出・URL 解決など意味が広すぎるため、新規コードでは何をしているかが伝わる動詞を選ぶ。

| やっていること              | 動詞        | 例                              |
| --------------------------- | ----------- | ------------------------------- |
| 入力から組み立てる          | `build`     | `buildImageUrl($path)`          |
| 形式を変換する              | `format`    | `formatImageSrc($path)`         |
| 生成する（署名付き URL 等） | `generate`  | `generateImageUrl($path)`       |
| 取得する                    | `get`       | `getImageUrl($path)`            |
| 正規化する                  | `normalize` | `normalizeRemoteImageUrl($url)` |

Laravel 由来の `resolve()` は、そのためだけに変更しない。

## 返却形式が変わるものを名前で限定しない

環境や設定で返す形式が変わる場合は、特定の形式を名前に入れず、PHPDoc で補足する。
例: `ImageService::generateImageUrl()` は s3 なら署名付き URL、public なら公開 URL を返すため、`Signed` を付けない。

## メソッド名

| 操作 | Controller | Service |
|---|---|---|
| 一覧 / 詳細 | `index` / `show` | `index` / `show` |
| 作成 | `store` | `create` |
| 更新 | `update` | `update` |
| 削除 | `destroy` | `delete` |
| 一括 | `bulkStore` / `bulkUpdate` / `bulkDestroy` | `bulkCreate` / `bulkUpdate` / `bulkDelete` |

FormRequest のクラス名は `{対象}{Controller のメソッド名}Request`（例: `ShoppingItemBulkStoreRequest`）。
真偽値を返すメソッドは `is` / `has` で始める。`onGracePeriod` など既存の名前は、そのためだけに変更しない。

Model の状態を変えるメソッドは、カラムの操作ではなく業務上の行為を名前にする（例: `decrementAiMonthlyRemaining()` ではなく `consumeAiUsage()`）。

## フィールド名

| 場所 | 形式 | 例 |
|---|---|---|
| DB のカラム | snake_case。真偽値は `is_`、日時は `_at` | `category_id`, `is_checked`, `published_at` |
| リクエストボディ・レスポンス | camelCase | `categoryId`, `isChecked` |
| GET のクエリパラメータ | snake_case | `recipe_name`, `category_ids` |
| client の型（`src/features/<機能>/types/api.ts`。移行前は `src/types/api/`） | API のキーと同じ | `categoryId` |

同じものには、既存のカラムや API キーと同じ名前を使う。言い換えた別名を作らない。
