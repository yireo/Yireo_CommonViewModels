<?php
declare(strict_types=1);

namespace Yireo\CommonViewModels\Test\Integration\ViewModel;

use Magento\Framework\Data\Form\FormKey as FormKeyModel;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\CommonViewModels\ViewModel\FormKey;

#[AppArea('frontend')]
class FormKeyTest extends TestCase
{
    /**
     * @return void
     */
    public function testIfTokenIsTheSessionFormKey(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $viewModel = $objectManager->create(FormKey::class);

        $token = $viewModel->getToken();
        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9]{16}$/', $token);
        $this->assertTrue($viewModel->isPresent());
        $this->assertSame($token, $objectManager->get(FormKeyModel::class)->getFormKey());
        $this->assertSame($token, $objectManager->create(FormKey::class)->getToken());
    }
}
