#!/bin/bash
# Api のテストをまとめて実行する（仕様書: tests/docs/03_Api/）
cd "$(dirname "$0")/../.." || exit 1
./vendor/bin/sail test tests/Cases/Api --stop-on-failure
