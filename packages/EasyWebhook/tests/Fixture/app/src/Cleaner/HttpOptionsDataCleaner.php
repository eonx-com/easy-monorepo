<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Fixture\App\Cleaner;

use EonX\EasyWebhook\Common\Cleaner\DataCleanerInterface;

final class HttpOptionsDataCleaner implements DataCleanerInterface
{
    public function cleanUpData(array $data): array
    {
        $data['http_options'] = '{"headers":{"X-Some-Header":"some-clean-value"}}';

        return $data;
    }
}
