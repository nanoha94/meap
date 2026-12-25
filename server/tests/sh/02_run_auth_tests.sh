#!/bin/bash
# Auth のテストをまとめて実行する（仕様書: tests/docs/02_Auth/）
cd "$(dirname "$0")/../.." || exit 1
./vendor/bin/sail test tests/Cases/Auth --stop-on-failure
