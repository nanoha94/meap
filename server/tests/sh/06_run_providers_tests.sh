#!/bin/bash
# Providers のテストをまとめて実行する（仕様書: tests/docs/06_Providers/）
cd "$(dirname "$0")/../.." || exit 1
./vendor/bin/sail test tests/Cases/Providers --stop-on-failure
