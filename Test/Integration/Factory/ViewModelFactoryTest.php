<?php
declare(strict_types=1);

namespace Yireo\CommonViewModels\Test\Integration\Factory;

use InvalidArgumentException;
use Magento\Framework\DataObject;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\CommonViewModels\Factory\ViewModelFactory;
use Yireo\CommonViewModels\ViewModel\FormKey;
use Yireo\CommonViewModels\ViewModel\Product;

class ViewModelFactoryTest extends TestCase
{
    /**
     * @return void
     */
    public function testIfViewModelIsCreated(): void
    {
        $this->assertInstanceOf(FormKey::class, $this->getFactory()->create(FormKey::class));
    }

    /**
     * @return void
     */
    public function testIfNewInstanceIsCreatedEveryTime(): void
    {
        $factory = $this->getFactory();
        $this->assertNotSame($factory->create(Product::class), $factory->create(Product::class));
    }

    /**
     * @return void
     */
    public function testIfNonViewModelIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->getFactory()->create(DataObject::class);
    }

    /**
     * @return ViewModelFactory
     */
    private function getFactory(): ViewModelFactory
    {
        return Bootstrap::getObjectManager()->get(ViewModelFactory::class);
    }
}
