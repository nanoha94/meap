---
paths:
  - "client/src/**/*.{ts,tsx}"
---

# Client コーディング規約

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
