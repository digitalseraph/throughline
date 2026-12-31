<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class DevContainersTest extends TestCase
{
    /** Settings that hold no key and point nowhere, although their names look like it. */
    private const HARMLESS = [
        'AUTH_PASSWORD_BROKER', 'AUTH_PASSWORD_RESET_TOKEN_TABLE', 'AUTH_PASSWORD_TIMEOUT',
        'AWS_USE_PATH_STYLE_ENDPOINT', 'DB_FOREIGN_KEYS', 'MEMCACHED_PERSISTENT_ID',
    ];

    public function test_compose_decides_every_setting_that_can_reach_an_account(): void
    {
        $root = dirname(__DIR__, 2);
        $config = implode('', array_map('file_get_contents', glob("$root/config/*.php")));
        preg_match_all("/env\('([A-Z_0-9]*(?:KEY|SECRET|TOKEN|PASSWORD|DSN|URL|WEBHOOK|ENDPOINT|APP_ID|CLIENT_ID|SOCKET)[A-Z_0-9]*)'/", $config, $names);
        $compose = file_get_contents("$root/compose.yaml");

        $undecided = array_filter(
            array_diff(array_unique($names[1]), self::HARMLESS),
            fn (string $name) => ! preg_match("/^ +$name: /m", $compose),
        );

        $this->assertSame([], array_values($undecided), 'Add these to x-off in compose.yaml, or .env decides them.');
    }

    public function test_compose_holds_no_key(): void
    {
        $compose = file_get_contents(dirname(__DIR__, 2).'/compose.yaml');
        preg_match('/^x-off: &off\n((?:  .+\n)+)/m', $compose, $off);

        $this->assertNotEmpty($off);
        $this->assertDoesNotMatchRegularExpression('/^  [A-Z_0-9]+: (?!""( #.*)?$)/m', $off[1]);
    }

    public function test_the_browser_image_has_the_playwright_version_of_the_project(): void
    {
        $root = dirname(__DIR__, 2);
        $lock = json_decode(file_get_contents("$root/package-lock.json"), true);
        $version = $lock['packages']['node_modules/@playwright/test']['version'];

        $this->assertStringContainsString("playwright@$version install", file_get_contents("$root/docker/dev.Dockerfile"));
    }
}
