# Swagger 定義書き換え計画

`@OA` コメント形式の Swagger 定義を、swagger-php の新形式（`OpenApi\Spec` の属性）に書き換える。

着手条件: `docs/PHP・Laravel更新計画.md` が終わっていること。この計画を終えてから `docs/ドメインモデル移行計画.md` に進む。

## 現状（2026-12-29）

- Laravel 13 への更新で `l5-swagger` を 9.0.1 から 12.0.1 に上げた（9.0.1 は Laravel 13 に未対応）
- 12.0.1 は `@OA` コメントを読まないため、`l5-swagger:generate` は `Required @OA\Info() not found` などで失敗する。**書き換えが終わるまで定義を生成できない**
- API の動作と本番には影響しない（`l5-swagger` は開発用の依存）
- 読み取り用のクラスを追加して生成を続ける方法は、採用しなかった
- 書き換えるまでに API を変える場合は、これまでどおり `@OA` 形式で書き、この計画でまとめて書き換える

## 対象

`server/app/` の 49 ファイル、`@OA` などを含む行が約 1000 行（2026-12-28 に検索）。

## 方針

- 書き換え先は `OpenApi\Spec`。従来の属性形式（`OpenApi\Attributes`）と `classic` 方式は、`@OA` と同じく swagger-php 8 で削除される
- `l5-swagger` の読み取り方式（`scanOptions.mode`）は `spec` を指定する
- 移行の途中は `@OA` の部分が読まれないため、定義全体の比較は、すべて書き換えた後に行う

## 着手時に決めること

- 変換方法。`@OA` コメントから新形式へ直接変換する公式ツールはない
  - 案 1: [有志の Rector 設定](https://github.com/zircote/swagger-php/issues/1047)で属性形式にし、公式の [Rector セット](https://zircote.github.io/swagger-php/guide/migrating-to-spec.html)（`classic-to-spec.php`）で新形式にする。有志の設定が今の版で動くかは不明なので、数ファイルで試す
  - 案 2: 手作業で書き換える
- 段階の分け方。1 セッションで 1 段階にする

## 確認方法

更新前（`5179e8f`）の版で生成した `api-docs.json` と、書き換え後の生成結果を比べる。

- 出力の版は 3.0.0 のままにする（`spec` 方式の既定は 3.1.0）
- 参照されない Schema は既定で削除されるため、差分を確認する

## 合わせて直すもの

- `.claude/skills/swagger-response/SKILL.md` の記述例を新形式にする
- `CLAUDE.md`、`README.md`、`docs/PHP・Laravel更新計画.md` の「生成できない」旨の記述を消す
