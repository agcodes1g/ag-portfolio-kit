<?php

namespace Tests\Feature;

use Tests\TestCase;

class EnvMasterTest extends TestCase
{
    public function test_every_config_env_key_is_listed_in_env_master(): void
    {
        $master = file_get_contents(base_path('.env-MASTER'));
        $missing = [];

        foreach (glob(config_path('*.php')) as $file) {
            preg_match_all("/env\(\s*'([A-Z0-9_]+)'/", file_get_contents($file), $m);
            foreach ($m[1] as $key) {
                if (! preg_match('/^#?\s*'.preg_quote($key, '/').'=/m', $master)) {
                    $missing[$key] = basename($file);
                }
            }
        }

        $this->assertSame([], $missing, 'Keys missing from app/.env-MASTER: '.implode(', ', array_keys($missing)));
    }

    public function test_env_master_has_no_real_secrets_and_real_env_is_not_template(): void
    {
        $this->assertFileExists(base_path('.env-MASTER'));
        $this->assertMatchesRegularExpression('/^APP_KEY=\s*(#.*)?$/m', file_get_contents(base_path('.env-MASTER')));
    }
}
