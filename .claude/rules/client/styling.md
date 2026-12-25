---
paths:
  - "client/src/**/*.{ts,tsx}"
---

# Client スタイリング規約（Tailwind）

## 色

色は `client/tailwind.config.js` で定義したトークンだけを使う。`theme.colors` を上書きしているため、`gray-500` や `gray-800` など Tailwind 標準の色は存在しない。

| トークン | 用途 |
|---|---|
| `primary.main` | ボタン（保存・追加・購入等）、本文リンク、UI 状態（ナビ現在地・今日・選択枠）、操作アイコン |
| `primary.light` / `primary.background` | ページ地、選択中の面、ホバー地 |
| `gray.*` | キャンセル・副次ボタン、補助テキスト、補助アイコン |
| `alert.*` | 削除ボタン、エラーメッセージ |
| `success.*` | 成功・完了の表示 |
| `accent.*` | 「おすすめ」の強調のみ |
| `secondary.*` | 装飾のみ。ボタン・操作要素には使わない |
| `black` | 見出し・本文、戻る/閉じる/メニューアイコン |
| `white` | ボタン上の文字・アイコン、カード背景 |

- 本文リンクは `text-primary-main underline`
- 月送りやページネーションなど画面内のナビは、ボタンコンポーネントではなく `primary.main` のアイコン・テキストにする
- LP と買い物リストには `accent` を背景や文字に使った既存箇所がある。それを前例にして新しく増やさない

## ボタンの `colorVariant`

| 値 | 使う場面 |
|---|---|
| `PRIMARY`（デフォルト） | 押すとデータが作られる・変わる（保存・追加・送信・購入・登録・確認） |
| `GRAY` | 何も起こらず閉じる、副次操作 |
| `ALERT` | 削除・破壊的操作 |

`Button` / `ButtonLink` / `TextButton` は 3 値すべて、`HeaderTextButton` は `PRIMARY` と `GRAY` だけを受け取る。
`ACCENT` はボタンではなく `Label` の「おすすめ」バッジで使う。

```tsx
<Button type="submit">保存する</Button>
<Button colorVariant={COLOR_VARIANT.GRAY}>キャンセル</Button>
<Button colorVariant={COLOR_VARIANT.ALERT}>削除する</Button>
<Label label="おすすめ" colorVariant={COLOR_VARIANT.ACCENT} />
```

## font-weight

強調・見出し・ラベルは `font-bold`、通常テキストは指定なしにする。`font-semibold` は使わない。
Noto Sans JP は 400 と 700 しか読み込んでおらず（`client/src/constants/fonts.ts`）、600 は意図した太さで表示されないため。
