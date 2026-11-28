<?php
declare(strict_types=1);

namespace Yireo\CommonViewModels\Test\Unit\Observer;

use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Template;
use PHPUnit\Framework\TestCase;
use Yireo\CommonViewModels\Factory\ViewModelFactory;
use Yireo\CommonViewModels\Observer\AddViewModelFactoryToBlocks;

class AddViewModelFactoryToBlocksTest extends TestCase
{
    /**
     * @return void
     */
    public function testIfFactoryIsAssignedToTemplateBlock(): void
    {
        $viewModelFactory = $this->createStub(ViewModelFactory::class);
        $block = $this->createMock(Template::class);
        $block->expects($this->once())->method('assign')->with('viewModelFactory', $viewModelFactory);

        (new AddViewModelFactoryToBlocks($viewModelFactory))->execute($this->createObserver($block));
    }

    /**
     * @return void
     */
    public function testIfOtherBlockIsIgnored(): void
    {
        $block = $this->createMock(AbstractBlock::class);
        $block->expects($this->never())->method($this->anything());

        $observer = new AddViewModelFactoryToBlocks($this->createStub(ViewModelFactory::class));
        $observer->execute($this->createObserver($block));
    }

    /**
     * @return void
     */
    public function testIfMissingBlockIsIgnored(): void
    {
        $observer = new AddViewModelFactoryToBlocks($this->createStub(ViewModelFactory::class));
        $observer->execute($this->createObserver(null));
        $this->addToAssertionCount(1);
    }

    /**
     * @param AbstractBlock|null $block
     * @return Observer
     */
    private function createObserver(?AbstractBlock $block): Observer
    {
        return new Observer(['event' => new Event(['block' => $block])]);
    }
}
