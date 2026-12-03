<?php

namespace Tests\Feature;

use Tests\TestCase;

class DatabaseEngineConfigTest extends TestCase
{
    /** DB_ENGINE=InnoDB in the server .env must actually reach the MySQL connection (MyISAM breaks migrations on cPanel). */
    public function test_db_engine_env_is_wired_into_the_mysql_connections(): void
    {
        $src = file_get_contents(config_path('database.php'));
        $this->assertSame(2, substr_count($src, "'engine' => env('DB_ENGINE')"), 'mysql and mariadb must read DB_ENGINE');
        $this->assertStringNotContainsString("'engine' => null", $src);
    }
}
