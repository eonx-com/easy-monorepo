<?php
declare(strict_types=1);

namespace EonX\EasyTemplatingBlock\Tests\Stub\Renderer;

use EonX\EasyTemplatingBlock\Common\Renderer\AbstractSimpleTemplatingBlockRenderer;
use EonX\EasyTemplatingBlock\Common\ValueObject\AbstractTemplatingBlock;
use EonX\EasyTemplatingBlock\Common\ValueObject\TemplateBlock;
use EonX\EasyTemplatingBlock\Common\ValueObject\TextBlock;

final class BlockNameRendererStub extends AbstractSimpleTemplatingBlockRenderer
{
    public function __construct(int $priority)
    {
        $this->doSetPriority($priority);
    }

    public function renderBlock(AbstractTemplatingBlock $block): string
    {
        return $block->getName();
    }

    /**
     * @return string[]
     */
    protected function getSupportedBlockClasses(): array
    {
        return [TemplateBlock::class, TextBlock::class];
    }
}
