---
paths:
  - "server/app/**/*.php"
  - "server/routes/**/*.php"
---

# Server 設計規約

新しく書くときは、同じ種類の既存ファイル（買い物アイテム、レシピなど）を先に読んで形を合わせる。

## Controller（`Http/Controllers/Api/`）

- `ApiController` を継承し、Service はコンストラクタで注入する
- 業務ロジックと DB 操作は書かない。入力を受け取り、Service を呼び、レスポンスを返すだけにする
- 各メソッドは `$operation`（`operations.*`）と `$failedMessage`（`api.*_failed`）を用意し、`executeWithExceptionHandling()` で包む
- Group は `$this->getUserGroup($request)` で取得する
- レスポンスは `ApiResponse` トレイトのメソッド（`indexResponse` / `createdResponse` / `deletedResponse` など）で返す。`response()->json()` を直接書かない

## 処理の置き場所

| 処理 | 置き場所 | 例 |
|---|---|---|
| 1 つのモデルの値だけで決まる判定・計算・状態の変更 | Model | `Subscription::isActive()` |
| 決まった選択肢と、それに付随する値 | Enum | `GroupPlan::monthlyLimit()` |
| DB の行に対応しない値のまとまり | `Data/` | `ParsedRecipe` |
| 取得、保存、トランザクション、複数モデルの連携、外部 API、レスポンスの整形 | Service | `MealPlanService::update()` |

## Model（`Models/`）

- 状態を変えるメソッドは属性の変更だけを行う。`save()`、行ロック、トランザクションは Service が持つ
- `HttpException`、`__()`、Request を使わない。できるかどうかを真偽値で返し、エラーは Service が投げる
- Service を呼ばない
- `Models/` にサブフォルダを作らず、クラス名も変えない。`image_mappings.related_model` にクラス名（`App\Models\Recipe` など）を保存しているため、変えると既存の画像の紐づけが切れる

例外は、`Group` の削除時に `ImageService` を呼ぶ処理だけにする。どの経路で世帯を削除しても画像が後始末されるようにするためで、新しい処理の前例にしない。

`Group::createGroup()` と `Group::refreshGroupSize()` はこの規約に合っていないが、`docs/ドメインモデル移行計画.md` で Service に移す。

```php
// Model: ルールだけを持つ
public function hasAiUsageRemaining(): bool
{
    return $this->ai_monthly_remaining > 0 || $this->ai_pack_remaining > 0;
}

// Service: ロック、エラー、保存を受け持つ
if (! $lockedGroup->hasAiUsageRemaining()) {
    throw new HttpException(/* ... */);
}
$lockedGroup->consumeAiUsage();
$lockedGroup->save();
```

## Service（`Services/`）

- Group に属するデータの CRUD は `AbstractDomainService` を継承する。標準の処理で足りる部分は再実装せず、`getSelectColumns` / `getWithColumns` / `getCreateFields` / `formatIndexResponse` などの差し替えで対応する
- `getCreateFields` / `getUpdateFields` は `'DB カラム名' => 'リクエストのキー'` の形で書く
- `Group $group` は引数の最後に置く（`create($data, $group)`、`update($id, $data, $group)`）
- 複数の書き込みは `DB::transaction()` にまとめる
- 利用者に返すエラーは `HttpException` に `HttpStatusCode` の値と `__()` の文言を渡して投げる

## FormRequest（`Http/Requests/`）

- API は `BaseApiRequest`、認証は `BaseAuthRequest` を継承する。`BaseApiRequest` は Group への所属を必須にするため、所属を前提にしない API（`UserUpdateRequest`、`ImageUserUploadRequest`）は `BaseRequest` を直接継承する
- `rules()` / `messages()` / `getOperationKey()` をそろえる
- 件数や文字数の上限は `App\Support\ValidationLimits` の定数を使う。数値を直書きしない
- ID の存在確認は `Rule::exists(...)->where('group_id', $groupId)` で自分の Group に絞る
