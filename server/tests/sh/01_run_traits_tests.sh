#!/bin/bash
# Traits のテストをまとめて実行する（仕様書: tests/docs/01_Traits/）
cd "$(dirname "$0")/../.." || exit 1
./vendor/bin/sail test tests/Cases/Traits --stop-on-failure
