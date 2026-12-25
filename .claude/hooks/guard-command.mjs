// PreToolUse: DB を作り直すコマンドと、秘密情報ファイルの読み出しを止める
import { readFileSync } from 'node:fs';

const { tool_input: input = {} } = JSON.parse(readFileSync(0, 'utf8'));
const command = input.command ?? '';

const RULES = [
    {
        pattern: /artisan\b[^\n;&|]*\s(migrate:(fresh|refresh|reset)|db:wipe)\b/,
        reason: 'DB のデータが消えるコマンドは禁止です。必要な場合はユーザーに実行してもらってください。',
    },
    {
        pattern:
            /(^|[\s;&|(])(cat|type|head|tail|less|more|grep|rg|sed|awk|source|Get-Content|gc|Select-String)\s[^\n;&|]*(\.env(?!\.example)(\.\w+)*(?=$|[\s"';&|)])|certificates[\\/])/i,
        reason: '.env と certificates/ の中身は読み出し禁止です。項目名の確認には .env.example を使ってください。',
    },
];

const rule = RULES.find(({ pattern }) => pattern.test(command));

if (rule) {
    console.error(rule.reason);
    process.exit(2);
}
