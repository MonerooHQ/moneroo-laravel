<?php

namespace Moneroo\Laravel\Tests;

use Moneroo\Laravel\Config;
use PHPUnit\Framework\Attributes\Test;

class ConfigTest extends TestCase
{
    /**
     * The version must be a bare semver string, since the user agent prepends "v" and release-please rewrites it.
     */
    #[Test]
    public function version_is_a_bare_semver_string(): void
    {
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', Config::VERSION);
    }
}
