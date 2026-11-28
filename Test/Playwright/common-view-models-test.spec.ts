import {test, LUMA_THEME} from './lib/common-view-models';
import {defineCommonViewModelsTests} from './lib/common-view-models-tests';

test.describe('Common ViewModels (Luma)', function () {
    defineCommonViewModelsTests(LUMA_THEME);
});
