<?php

namespace Moneroo\Laravel\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

class BoostTest extends TestCase
{
    /**
     * The path to the Boost resources shipped with the package.
     */
    private const BOOST_PATH = __DIR__ . '/../resources/boost';

    /**
     * Boost should be able to load and render the package AI guidelines.
     */
    #[Test]
    public function it_ships_renderable_boost_guidelines(): void
    {
        $path = self::BOOST_PATH . '/guidelines/core.blade.php';

        $this->assertFileExists($path);

        $guidelines = file_get_contents($path);

        $this->assertIsString($guidelines);
        $this->assertStringContainsString('## Moneroo Laravel SDK', $guidelines);
        $this->assertStringContainsString('checkout_url', $guidelines);

        $rendered = Blade::render($guidelines);

        $this->assertStringContainsString('## Moneroo Laravel SDK', $rendered);
        $this->assertStringContainsString('checkout_url', $rendered);
        $this->assertStringNotContainsString('@verbatim', $rendered);
        $this->assertStringNotContainsString('@endverbatim', $rendered);
    }

    /**
     * Every package skill should follow the Agent Skills layout.
     */
    #[Test]
    public function it_ships_valid_boost_skills(): void
    {
        $directories = glob(self::BOOST_PATH . '/skills/*', GLOB_ONLYDIR);

        $this->assertNotEmpty($directories);

        foreach ($directories as $directory) {
            $name = basename($directory);
            $path = $directory . '/SKILL.md';

            $this->assertFileExists($path, "Missing SKILL.md for the [{$name}] skill.");

            $skill = file_get_contents($path);

            $this->assertIsString($skill);
            $this->assertMatchesRegularExpression(
                '/\A---\Rname: (?<name>[a-z0-9-]{1,64})\Rdescription: (?<description>.+)\R---\R/',
                $skill,
            );

            preg_match('/^name: (?<name>[a-z0-9-]+)$/m', $skill, $matches);

            $this->assertArrayHasKey('name', $matches);
            $this->assertSame($name, $matches['name'], 'The skill name must match its directory.');
            $this->assertStringContainsString('## When to use this skill', $skill);
            $this->assertStringContainsString('Moneroo', $skill);
        }
    }
}
