<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HttpsUrlsTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_form_posts_to_https_when_app_url_is_https_even_if_the_proxy_says_http(): void
    {
        config(['app.url' => 'https://secure.example.com']);

        $res = $this->withHeaders(['X-Forwarded-Proto' => 'http', 'CF-Visitor' => '{"scheme":"https"}'])->get('admin/login')->assertOk();
        $this->assertMatchesRegularExpression('#<form method="POST" action="https://[^"]+/admin/login"#', $res->getContent());
        $res->assertHeader('Strict-Transport-Security');
    }

    public function test_local_http_app_url_is_left_alone(): void
    {
        config(['app.url' => 'http://portfolio.test']);

        $res = $this->get('admin/login')->assertOk();
        $this->assertMatchesRegularExpression('#<form method="POST" action="http://[^"]+/admin/login"#', $res->getContent());
        $res->assertHeaderMissing('Strict-Transport-Security');
    }
}
