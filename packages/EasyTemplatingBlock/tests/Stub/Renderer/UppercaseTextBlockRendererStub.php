<?php
declare(strict_types=1);

namespace EonX\EasyTemplatingBlock\Tests\Stub\Renderer;

use EonX\EasyTemplatingBlock\Common\Renderer\AbstractSimpleTemplatingBlockRenderer;
use EonX\EasyTemplatingBlock\Common\ValueObject\AbstractTemplatingBlock;
use EonX\EasyTemplatingBlock\Common\ValueObject\TextBlock;

final class UppercaseTextBlockRendererStub extends AbstractSimpleTemplatingBlockRenderer
{
    public function __construct(int $priority)
    {
        $this->doSetPriority($priority);
    }

    /**
     * @param \EonX\EasyTemplatingBlock\Common\ValueObject\TextBlock $block
     */
    public function renderBlock(AbstractTemplatingBlock $block): string
    {
        return \strtoupper($block->getContents());
    }

    /**
     * @return string[]
     */
    protected function getSupportedBlockClasses(): array
    {
        return [TextBlock::class];
    }
}
