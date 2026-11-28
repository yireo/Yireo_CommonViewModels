#!/bin/bash
# Install the fixture module Yireo_CommonViewModelsTestFixture, needed by the Playwright tests (never in production)
set -e
MODULE_DIR=$(cd "$(dirname "$(readlink -f "$0")")" && pwd)

composer config repositories.yireo-common-view-models-test-fixture path "$MODULE_DIR/Test/Fixture/CommonViewModelsTestFixture"
composer show yireo/magento2-common-view-models-test-fixture >/dev/null 2>&1 \
  || composer require -n -- yireo/magento2-common-view-models-test-fixture:@dev
bin/magento module:enable Yireo_CommonViewModelsTestFixture
