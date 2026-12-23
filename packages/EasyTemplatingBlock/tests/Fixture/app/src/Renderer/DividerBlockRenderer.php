<?php
declare(strict_types=1);

namespace EonX\EasyTemplatingBlock\Tests\Fixture\App\Renderer;

use EonX\EasyTemplatingBlock\Common\Renderer\AbstractSimpleTemplatingBlockRenderer;
use EonX\EasyTemplatingBlock\Common\ValueObject\AbstractTemplatingBlock;
use EonX\EasyTemplatingBlock\Tests\Fixture\App\ValueObject\DividerBlock;

final class DividerBlockRenderer extends AbstractSimpleTemplatingBlockRenderer
{
    public function renderBlock(AbstractTemplatingBlock $block): string
    {
        return '<hr>';
    }

    /**
     * @return string[]
     */
    protected function getSupportedBlockClasses(): array
    {
        return [DividerBlock::class];
    }
}
