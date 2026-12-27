// PreToolUse: DB を作り直すコマンドと秘密情報ファイルの読み出しを止め、本番に影響するコマンドは実行前に確認する
import { readFileSync } from 'node:fs';

const { tool_input: input = {} } = JSON.parse(readFileSync(0, 'utf8'));
const command = input.command ?? '';

const DENY_RULES = [
    {
        pattern: /artisan\b[^\n;&|]*\s(migrate:(fresh|refresh|reset)|db:wipe)\b/,
        reason: 'DB のデータが消えるコマンドは禁止です。必要な場合はユーザーに実行してもらってください。',
    },
    {
        // process.env / import.meta.env はコード内の参照なので止めない
        pattern:
            /(^|[\s;&|(])(cat|type|head|tail|less|more|grep|rg|sed|awk|source|Get-Content|gc|Select-String)(?=[\s<])[^\n;&|]*((?<!\bprocess|\bimport\.meta)\.env(?!\.example)(\.\w+)*(?=$|[\s"';&|)])|certificates[\\/])/i,
        reason: '.env と certificates/ の中身は読み出し禁止です。項目名の確認には .env.example を使ってください。',
    },
];

// コマンド名として書かれた位置（行頭、区切りの直後、bash -c の引用符内、npx の後）
const START = String.raw`(?:^|[;&|({\n]|-l?c\s+["']|\bnpx\s+(?:-\S+\s+)*)\s*`;

// Railway / Vercel は対象の環境がコマンドから分からないことがあるため、参照系以外はすべて確認する
const runsCli = (text, name, readOnly) =>
    new RegExp(
        `${START}${name}(?:\\.cmd|\\.exe)?(?![\\w.-])(?!\\s+(?:${readOnly}|--help|--version)(?![\\w-]))`,
        'i',
    ).test(text);

// 本番のホスト。dev.meap-app.com / dev.api.meap-app.com は含まない
const PRODUCTION_HOST = /(?<![\w.-])(api\.)?meap-app\.com/i;
const HTTP_CLIENT = /\b(curl|wget|Invoke-RestMethod|Invoke-WebRequest|irm|iwr)\b/i;
// -d / -F / -T は curl の大文字小文字を区別する（-D や -f は読み取り）
const HTTP_WRITE_METHOD = /\s(-X\s*|--request[\s=]+|-Method\s+)["']?(POST|PUT|PATCH|DELETE)\b/i;
const HTTP_WRITE_BODY =
    /\s(-[dFT](?=[\s"'@=]|\w+=)|--data[\w-]*|--form[\w-]*|--json|--upload-file|--post-data|--post-file|-Body|-InFile)(?![a-z])/;

// main への push かどうか。送り先がコマンドから分からない場合も確認する
const pushesToMain = (text) =>
    [...text.matchAll(/\bgit(?:\s+-[Cc]\s+(?:"[^"]*"|'[^']*'|\S+))*\s+push\b([^\n;&|]*)/g)].some(([, rest]) => {
        const args = rest.split(/\s+/).map((arg) => arg.replace(/["')]/g, ''));
        if (args.some((arg) => arg === '--all' || arg === '--mirror')) return true;
        const [, ...refspecs] = args.filter((arg) => arg && !arg.startsWith('-') && !/^\d?>/.test(arg));
        if (refspecs.length === 0) return true;
        return refspecs.some((ref) => /^(HEAD|@)$|(^|[:/+])main$|\$/.test(ref));
    });

const ASK_RULES = [
    {
        test: pushesToMain,
        reason: 'main への push（または送り先を指定していない push）は本番にデプロイされる可能性があります。',
    },
    {
        test: (text) => new RegExp(`${START}gh\\s+pr\\s+merge\\b`).test(text),
        reason: 'プルリクエストのマージは本番にデプロイされる可能性があります。',
    },
    {
        test: (text) => runsCli(text, 'railway', 'status|logs|whoami|list'),
        reason: 'Railway の操作は本番環境を変更する可能性があります。対象の環境を確認してください。',
    },
    {
        test: (text) => runsCli(text, 'vercel', 'whoami|ls|list|logs|inspect'),
        reason: 'Vercel の操作は本番環境を変更する可能性があります。対象の環境を確認してください。',
    },
    {
        test: (text) =>
            HTTP_CLIENT.test(text) &&
            PRODUCTION_HOST.test(text) &&
            (HTTP_WRITE_METHOD.test(text) || HTTP_WRITE_BODY.test(text)),
        reason: '本番の API・サイトへ書き込むリクエストです。',
    },
    {
        test: (text) =>
            /\b(psql|pg_restore)\b[^\n]*(rlwy\.net|railway\.(app|internal))|artisan\b[^\n;&|]*--env[\s=]+production\b/i.test(
                text,
            ),
        reason: '本番の DB・環境を直接操作する可能性があります。',
    },
];

const denied = DENY_RULES.find(({ pattern }) => pattern.test(command));

if (denied) {
    console.error(denied.reason);
    process.exit(2);
}

const asked = ASK_RULES.find(({ test }) => test(command));

if (asked) {
    console.log(
        JSON.stringify({
            hookSpecificOutput: {
                hookEventName: 'PreToolUse',
                permissionDecision: 'ask',
                permissionDecisionReason: asked.reason,
            },
        }),
    );
}
