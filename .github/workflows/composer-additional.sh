# The Playwright tests need the fixture module Yireo_CommonViewModelsTestFixture, which creates a category and products, and adds ViewModel output to the homepage
case "${GITHUB_JOB:-$CI_JOB_NAME}" in playwright*)
  composer config repositories.local-source path /tmp/magento/package-source
  composer config repositories.local-source-fixture path /tmp/magento/package-source/Test/Fixture/CommonViewModelsTestFixture
  composer require -n -- yireo/magento2-common-view-models:@dev yireo/magento2-common-view-models-test-fixture:@dev
  ;;
esac
