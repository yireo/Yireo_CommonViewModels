<?php
declare(strict_types=1);

namespace Yireo\CommonViewModels\Test\Integration;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Module\ModuleList;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Class ModuleTest
 * @package Yireo\CommonViewModels\Test\Integration
 */
class ModuleTest extends TestCase
{
    /**
     * Test if the module is registered
     */
    public function testIfModuleIsRegistered()
    {
        $registrar = new ComponentRegistrar();
        $paths = $registrar->getPaths(ComponentRegistrar::MODULE);
        $this->assertArrayHasKey('Yireo_CommonViewModels', $paths);
    }

    /**
     * Test if the module is known and enabled
     */
    public function testIfModuleIsKnownAndEnabled()
    {
        $objectManager = Bootstrap::getObjectManager();
        $moduleList = $objectManager->create(ModuleList::class);
        $this->assertTrue($moduleList->has('Yireo_CommonViewModels'));
    }

    /**
     * Test if the module is loaded after its dependencies
     */
    public function testIfModuleIsLoadedAfterDependencies()
    {
        $objectManager = Bootstrap::getObjectManager();
        $moduleNames = $objectManager->create(ModuleList::class)->getNames();
        $position = array_search('Yireo_CommonViewModels', $moduleNames, true);
        $this->assertIsInt($position);
        $this->assertLessThan($position, array_search('Magento_Catalog', $moduleNames, true));
        $this->assertLessThan($position, array_search('Magento_Store', $moduleNames, true));
    }
}
