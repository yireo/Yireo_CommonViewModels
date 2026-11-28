<?php
declare(strict_types=1);

namespace Yireo\CommonViewModels\Test\Unit\Factory;

use InvalidArgumentException;
use Magento\Framework\DataObject;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\CommonViewModels\Factory\ViewModelFactory;
use Yireo\CommonViewModels\ViewModel\FormKey;

class ViewModelFactoryTest extends TestCase
{
    /**
     * @return void
     */
    public function testIfViewModelIsCreatedByObjectManager(): void
    {
        $viewModel = $this->createStub(FormKey::class);
        $objectManager = $this->createMock(ObjectManagerInterface::class);
        $objectManager->expects($this->once())->method('create')->with(FormKey::class)->willReturn($viewModel);

        $this->assertSame($viewModel, (new ViewModelFactory($objectManager))->create(FormKey::class));
    }

    /**
     * @param string $className
     * @return void
     */
    #[DataProvider('getInvalidClassNames')]
    public function testIfInvalidClassIsRejectedBeforeInstantiation(string $className): void
    {
        $objectManager = $this->createMock(ObjectManagerInterface::class);
        $objectManager->expects($this->never())->method('create');

        $this->expectException(InvalidArgumentException::class);
        (new ViewModelFactory($objectManager))->create($className);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function getInvalidClassNames(): array
    {
        return [
            'no view model' => [DataObject::class],
            'interface' => [ArgumentInterface::class],
            'unknown class' => ['Yireo\CommonViewModels\DoesNotExist'],
            'empty string' => [''],
        ];
    }
}
