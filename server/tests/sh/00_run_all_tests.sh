#!/bin/bash
# 01 以降の分類ごとのスクリプトを番号順にすべて実行する。
# 失敗した分類があっても残りは実行し、最後にまとめて表示して異常終了する。
cd "$(dirname "$0")" || exit 1

failed=()
for script in [0-9][0-9]_run_*_tests.sh; do
    [ "$script" = "00_run_all_tests.sh" ] && continue
    echo "=========================================="
    echo "実行中: $script"
    echo "=========================================="
    bash "$script" || failed+=("$script")
done

if [ ${#failed[@]} -gt 0 ]; then
    echo "失敗した分類:"
    printf '  %s\n' "${failed[@]}"
    exit 1
fi
echo "すべてのテストが成功しました。"
