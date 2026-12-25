// PostToolUse: Claude が編集した client/src のソースを Prettier で整形する
import { spawnSync } from 'node:child_process';
import { existsSync, readFileSync } from 'node:fs';
import path from 'node:path';

const { tool_input: input = {} } = JSON.parse(readFileSync(0, 'utf8'));
const root = process.env.CLAUDE_PROJECT_DIR ?? process.cwd();
const client = path.join(root, 'client');
const prettier = path.join(client, 'node_modules', 'prettier', 'bin', 'prettier.cjs');
const file = path.resolve(root, input.file_path ?? '');
const relative = path.relative(path.join(client, 'src'), file);
const isTarget = !relative.startsWith('..') && !path.isAbsolute(relative) && /\.(ts|tsx)$/.test(file);

if (!isTarget || !existsSync(file) || !existsSync(prettier)) process.exit(0);

const { status, stderr } = spawnSync(
    process.execPath,
    [prettier, '--log-level', 'error', '--write', file],
    { cwd: client, encoding: 'utf8' },
);

// 構文エラーなどで整形できないときは、内容を Claude に返す
if (status !== 0) {
    console.error(stderr);
    process.exit(2);
}
