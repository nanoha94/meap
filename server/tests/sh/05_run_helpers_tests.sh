#!/bin/bash
# Helpers のテストをまとめて実行する（仕様書: tests/docs/05_Helpers/）
cd "$(dirname "$0")/../.." || exit 1
./vendor/bin/sail test tests/Cases/Helpers --stop-on-failure
