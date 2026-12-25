#!/bin/bash
# Services のテストをまとめて実行する（仕様書: tests/docs/04_Services/）
cd "$(dirname "$0")/../.." || exit 1
./vendor/bin/sail test tests/Cases/Services --stop-on-failure
