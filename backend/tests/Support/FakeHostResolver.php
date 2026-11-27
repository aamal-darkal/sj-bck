<?php

namespace Tests\Support;

use App\Services\Booking\HostResolver;

/**
 * DNS for tests: every host resolves to a public documentation address unless a test sets its own answer.
 */
class FakeHostResolver extends HostResolver
{
    public const PUBLIC_ADDRESS = '93.184.216.34';

    /** @var array<string, list<string>> */
    private array $answers = [];

    /**
     * @param  list<string>  $addresses  an empty list means the name does not resolve
     */
    public function answer(string $host, array $addresses): void
    {
        $this->answers[strtolower($host)] = $addresses;
    }

    public function resolve(string $host): array
    {
        return $this->answers[strtolower($host)] ?? [self::PUBLIC_ADDRESS];
    }
}
