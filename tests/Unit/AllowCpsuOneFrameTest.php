<?php

namespace Tests\Unit;

use App\Http\Middleware\AllowCpsuOneFrame;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;

class AllowCpsuOneFrameTest extends TestCase
{
    private function frame(Response $response, ?string $ancestors = 'https://one.cpsu.edu.ph'): Response
    {
        config(['services.cpsu_one.frame_ancestors' => $ancestors]);

        return (new AllowCpsuOneFrame())->handle(Request::create('/'), fn () => $response);
    }

    public function test_appends_to_an_existing_policy_instead_of_replacing_it()
    {
        $res = $this->frame(new Response('', 200, ['Content-Security-Policy' => "default-src 'self'; frame-ancestors 'none'"]));

        $this->assertSame("default-src 'self'; frame-ancestors 'self' https://one.cpsu.edu.ph", $res->headers->get('Content-Security-Policy'));
    }

    public function test_replaces_x_frame_options()
    {
        $res = $this->frame(new Response('', 200, ['X-Frame-Options' => 'SAMEORIGIN']));

        $this->assertFalse($res->headers->has('X-Frame-Options'));
        $this->assertSame("frame-ancestors 'self' https://one.cpsu.edu.ph", $res->headers->get('Content-Security-Policy'));
    }

    public function test_does_nothing_when_not_configured()
    {
        $res = $this->frame(new Response('', 200, ['X-Frame-Options' => 'SAMEORIGIN']), '');

        $this->assertSame('SAMEORIGIN', $res->headers->get('X-Frame-Options'));
        $this->assertFalse($res->headers->has('Content-Security-Policy'));
    }
}
