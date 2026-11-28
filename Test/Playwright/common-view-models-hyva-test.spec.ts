import {test, HYVA_THEME} from './lib/common-view-models';
import {defineCommonViewModelsTests} from './lib/common-view-models-tests';

test.describe('Common ViewModels (Hyva)', function () {
    defineCommonViewModelsTests(HYVA_THEME);
});
