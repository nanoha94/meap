#!/bin/bash
# Console のテストをまとめて実行する（仕様書: tests/docs/08_Console/）
cd "$(dirname "$0")/../.." || exit 1
./vendor/bin/sail test tests/Cases/Console --stop-on-failure
