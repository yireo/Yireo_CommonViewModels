<?php
declare(strict_types=1);

namespace Yireo\CommonViewModels\Test\Integration\Observer;

use Magento\Framework\Event\Config\Reader as EventConfigReader;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Yireo\CommonViewModels\Factory\ViewModelFactory;
use Yireo\CommonViewModels\Observer\AddViewModelFactoryToBlocks;

class AddViewModelFactoryToBlocksTest extends TestCase
{
    private const EVENT_NAME = 'view_block_abstract_to_html_before';
    private const OBSERVER_NAME = 'Yireo_CommonViewModels::addViewModelFactoryToBlocks';

    /**
     * @return void
     */
    public function testIfObserverIsOnlyRegisteredInFrontend(): void
    {
        $reader = Bootstrap::getObjectManager()->get(EventConfigReader::class);

        $frontendObservers = $reader->read('frontend')[self::EVENT_NAME] ?? [];
        $this->assertArrayHasKey(self::OBSERVER_NAME, $frontendObservers);
        $this->assertSame(
            AddViewModelFactoryToBlocks::class,
            $frontendObservers[self::OBSERVER_NAME]['instance']
        );

        $this->assertArrayNotHasKey(self::OBSERVER_NAME, $reader->read('global')[self::EVENT_NAME] ?? []);
        $this->assertArrayNotHasKey(self::OBSERVER_NAME, $reader->read('adminhtml')[self::EVENT_NAME] ?? []);
    }

    /**
     * @return void
     */
    #[AppArea('frontend')]
    public function testIfFactoryIsAssignedToTemplateBlockInFrontend(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $block = $objectManager->get(LayoutInterface::class)->createBlock(Template::class);
        $objectManager->get(EventManager::class)->dispatch(self::EVENT_NAME, ['block' => $block]);

        $viewVars = (new ReflectionProperty(Template::class, '_viewVars'))->getValue($block);
        $this->assertArrayHasKey('viewModelFactory', $viewVars);
        $this->assertInstanceOf(ViewModelFactory::class, $viewVars['viewModelFactory']);
    }
}
