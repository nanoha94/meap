---
paths:
  - "client/src/**/*.{ts,tsx}"
---

# Client コーディング規約

## ディレクトリ構成

機能（ドメイン）に属するものは `src/features/<機能>/` にまとめ、ルート直下の各フォルダにはアプリ全体で使うものだけを置く。機能の一覧と依存の向きは `.claude/rules/domain-model.md` に従う。

```
src/
├─ app/                  ルーティングとデータ取得（画面の見た目は書かない）
├─ views/                すべての画面コンポーネント
├─ features/<機能>/
│  ├─ api/               API 呼び出し（useRecipeApi.ts など）
│  ├─ components/        その機能のコンポーネント
│  ├─ hooks/             フォームなど、React の state や effect を使う処理
│  ├─ stores/            Zustand の store
│  ├─ constants/
│  ├─ utils/             その機能の知識が必要な、React に依存しない関数
│  ├─ types/             api.ts（リクエスト・レスポンス）、form.ts（入力値）など
│  └─ index.ts           外部に公開するもの
├─ components/           elements/（部品）、layouts/（レイアウト）などの共通部品
├─ hooks/  stores/  constants/  utils/
├─ lib/                  axios などのライブラリの設定
└─ types/                どの機能にも属さない型（API の共通レスポンスなど）
```

- 必要なフォルダとファイルだけを作る
- ルート直下の共通フォルダは `features/` を import しない。例外は、アプリ全体を組み立てる `components/handlers/`、`components/navigation/`、`components/LoginLinks.tsx` と、複数の機能の型をまとめる `types/api/master.ts`
- 判定や計算はコンポーネントに書かず、`utils/` の関数にする
- 残り回数や契約状態など、server が判定するルールを client で作り直さない。API が返す値を使う

## ファイルの分け方

- どのディレクトリでも、中身が分かる名前のファイルに用途ごとに分ける。1 つだけでも名前を付ける
- `index.ts` は再 export だけに使う
- `page.tsx` など、Next.js が名前を決めるファイルは除く

## 型の置き場所

export する型は `types/`（機能に属するものは `features/<機能>/types/`）に置く。そのファイルの中だけで使う型（Props など）は、ファイル内に定義する。

外部ライブラリの型も同じで、使う機能が 1 つなら `features/<機能>/types/`、複数なら `src/types/` に、ライブラリ名のファイル（`square.ts` など）で置く。`vendor/` フォルダは作らない。

定数から作る型も `types/` に置き、定数は `import type` で参照する。

```ts
// features/billing/types/plan.ts
import type { BILLING_PLAN } from '../constants/plan';

export type BillingPlan = (typeof BILLING_PLAN)[keyof typeof BILLING_PLAN];
```

## 移行中の扱い

既存のコードは `docs/ドメインモデル移行計画.md` に沿って移し、別の作業のついでに移さない。移行が終わるまで、既存の場所（`src/models/<機能>/`、`src/types/api/` など）にある機能への追加は、同じ場所の同じ形に合わせる。

## ファイル内の順序

1. ディレクティブ（必要な場合のみ）: `'use client';` を 1 行目にシングルクォートで書き、直後に空行を 1 行入れる
2. import
3. ページ固有の定数・型・データ
4. メインコンポーネントと `export default`
5. サブコンポーネント（メインからのみ使うもの）。専用の定数・型は、そのサブコンポーネントの直前に置く

サブコンポーネントを `export default` より上に置かない。

## import の順序

外部、内部の順に並べ、間に空行を 1 行入れる。

- **外部**（`node_modules`）: `react` を先頭にし、以降はモジュール名の ABC 順
- **内部**（`@/`、相対パス）: パスの ABC 順

例外: `client/src/proxy.ts` は単独でコンパイルされるため、`@/` を使わず相対パスだけで import する。

## 例

```tsx
'use client';

import React from 'react';
import { CirclePlus } from 'lucide-react';
import { useForm } from 'react-hook-form';

import { Button } from '@/components';
import { BUTTON_TYPE } from '@/constants';
import { useDialog } from '@/hooks';

const ITEMS = ['a', 'b'] as const;

const Page = () => (
    <ul>
        {ITEMS.map((item) => (
            <ListItem key={item}>{item}</ListItem>
        ))}
    </ul>
);

export default Page;

type ListItemProps = {
    children: React.ReactNode;
};

const ListItem = ({ children }: ListItemProps) => <li>{children}</li>;
```

## 命名: 真偽値は `is` で始める

真偽値を返す関数と、状態を表す真偽値の変数・引数は `is` で始める。`requires` / `has` / `can` で始めない。

| 避ける | 推奨 |
|---|---|
| `requiresAuth()` | `isAuthRequired()` |
| `pathnameRequiresSessionInAuthLayout()` | `isSessionRequiredPathInAuthLayout()` |

新規追加・リネーム時に適用する。`hasAuthCookie` など既存の名前は、そのためだけに変更しない。

## 命名: `resolve` を使わない

`resolve` は意味が広すぎるため、何をしているかが伝わる名前にする（例: `getRecipeSortOption`、`normalizeServerSideApiBaseUrl`、`initialCategoryId`）。
`Promise.resolve`、`new Promise` の引数、`resolveConfig` など、言語やライブラリ由来の名前はそのまま使う。
