<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests must never touch the real upload folder (the seeder test would empty it).
        Storage::fake('local');

        // Every test starts at nine in the morning. Otherwise a test run late in the evening
        // would try to book tours that end after midnight, outside a guide's working hours.
        $this->travelTo(today()->setTime(9, 0));
    }
}
