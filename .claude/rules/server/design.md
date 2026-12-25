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
