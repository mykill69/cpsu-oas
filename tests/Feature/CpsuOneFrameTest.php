<?php

namespace Tests\Feature;

use Tests\TestCase;

class CpsuOneFrameTest extends TestCase
{
    public function test_cpsu_one_may_frame_pages_and_no_other_site_may()
    {
        config(['services.cpsu_one.frame_ancestors' => 'https://one.cpsu.edu.ph']);

        $this->get(route('login'))
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self' https://one.cpsu.edu.ph")
            ->assertHeaderMissing('X-Frame-Options');
    }
}
