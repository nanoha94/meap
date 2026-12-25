#!/bin/bash
# Data のテストをまとめて実行する（仕様書: tests/docs/07_Data/）
cd "$(dirname "$0")/../.." || exit 1
./vendor/bin/sail test tests/Cases/Data --stop-on-failure
