<?php
declare(strict_types=1);

namespace EonX\EasyTemplatingBlock\Tests\Fixture\App\Provider;

use EonX\EasyTemplatingBlock\Common\Provider\TemplatingBlockProviderInterface;
use EonX\EasyTemplatingBlock\Common\ValueObject\TemplateBlock;
use EonX\EasyTemplatingBlock\Common\ValueObject\TextBlock;
use EonX\EasyTemplatingBlock\Tests\Fixture\App\ValueObject\DividerBlock;

final class PageBlockProvider implements TemplatingBlockProviderInterface
{
    /**
     * @return iterable<\EonX\EasyTemplatingBlock\Common\ValueObject\AbstractTemplatingBlock>
     */
    public function getBlocksForEvent(string $event, ?array $context = null): iterable
    {
        return match ($event) {
            'page_header' => [TemplateBlock::create('greeting', 'greeting.html.twig')],
            'page_divider' => [new DividerBlock('divider')],
            'page_footer' => [TextBlock::create('copyright', '<footer>EonX</footer>')],
            'page_title' => [TextBlock::create('title', $context['title'] ?? 'No title')],
            'page_with_missing_template' => [TemplateBlock::create('missing', 'missing.html.twig')],
            default => [],
        };
    }
}
