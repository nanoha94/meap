---
paths:
  - "server/app/**/*.php"
  - "client/src/**/*.{ts,tsx}"
---

# ドメインモデル

業務のルールを、そのデータを持つモデルの近くに置く。Eloquent モデルをそのままドメインモデルとして使い、別の Entity クラス、Repository、UseCase の層は作らない。

## ドメインと用語

コード・API・画面で同じ言葉を使う。新しい言葉を作る前に、この表にないかを確認する。

client の列は `src/features/` の下のフォルダ名。移行前は `src/models/` にある。

| ドメイン | server の主なモデル | client | 用語 |
|---|---|---|---|
| ユーザー・世帯 | `User`, `Group`, `InvitationToken` | `user` | Group = 世帯。データの持ち主 |
| レシピ | `Recipe`, `RecipeStep`, `RecipeCategory` | `recipe` | |
| 食材 | `Ingredient`, `IngredientCategory`, `IngredientUnit` | `ingredient` | IngredientCategory はレシピごと、IngredientUnit は Group ごとに持つ |
| 献立 | `MealPlan`, `Meal`, `MealCategory` | `meal` | MealPlan = 1 日分の献立、Meal = その中の 1 食 |
| 買い物 | `ShoppingItem`, `ShoppingCategory`, `ShoppingTag` | `shopping` | |
| 課金・AI 利用枠 | `Subscription`, `BillingHistory`, `Group` の `plan` と `ai_*` | `billing`（今は共通フォルダに分散） | 月間枠 = `ai_monthly_remaining`、買い切り残高 = `ai_pack_remaining` |
| 画像 | `Image`, `ImageMapping` | `image` | |

日本語の表記は「カテゴリー」（長音 U+30FC）に統一する。長音のない「カテゴリ」や、ダッシュ記号を使った「カテゴリ―」は使わない。

## 子のデータは親を通して変更する

次の子は、Group から親を取得し、その親を通して取得・変更する。子の ID だけで取得・更新しない。

- `Recipe` → `RecipeStep`、`IngredientCategory`、食材の紐づけ
- `MealPlan` → `Meal`、レシピの紐づけ

## ドメイン間の依存

依存は次の向きだけにし、逆向きや循環を作らない。

- 買い物 → 献立、食材
- 献立 → レシピ
- レシピ → 食材、画像、課金・AI 利用枠
- 課金・AI 利用枠 → ユーザー・世帯
- ユーザー・世帯 → 画像

## 既存コードの扱い

新規のコードと、変更の対象になった処理に適用する。それ以外の既存コードは `docs/ドメインモデル移行計画.md` に沿って移し、別の作業のついでに直さない。
