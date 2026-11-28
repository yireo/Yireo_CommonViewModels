<?php
declare(strict_types=1);

namespace Yireo\CommonViewModels\Test\Unit\ViewModel;

use Magento\Framework\Data\Form\FormKey as FormKeyModel;
use PHPUnit\Framework\TestCase;
use Yireo\CommonViewModels\ViewModel\FormKey;

class FormKeyTest extends TestCase
{
    /**
     * @return void
     */
    public function testIfTokenIsReturned(): void
    {
        $formKeyModel = $this->createStub(FormKeyModel::class);
        $formKeyModel->method('getFormKey')->willReturn('abcdef1234567890');

        $this->assertSame('abcdef1234567890', (new FormKey($formKeyModel))->getToken());
    }

    /**
     * @return void
     */
    public function testIfMissingTokenIsReturnedAsString(): void
    {
        $formKeyModel = $this->createStub(FormKeyModel::class);
        $formKeyModel->method('getFormKey')->willReturn(null);

        $this->assertSame('', (new FormKey($formKeyModel))->getToken());
    }

    /**
     * @return void
     */
    public function testIfPresenceIsReturned(): void
    {
        $formKeyModel = $this->createStub(FormKeyModel::class);
        $formKeyModel->method('isPresent')->willReturnOnConsecutiveCalls(true, false);

        $formKey = new FormKey($formKeyModel);
        $this->assertTrue($formKey->isPresent());
        $this->assertFalse($formKey->isPresent());
    }
}
