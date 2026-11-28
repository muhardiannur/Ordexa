<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /** Test tidak pernah memanggil layanan luar: tanpa respons tiruan, permintaan gagal. */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }
}
