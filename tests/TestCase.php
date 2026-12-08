<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /** Dicek sebelum RefreshDatabase jalan: test hanya boleh memakai database di memori, bukan database asli. */
    protected function setUpTraits()
    {
        $database = config('database.connections.'.config('database.default').'.database');

        if ($database !== ':memory:') {
            throw new RuntimeException("Test dihentikan: database '{$database}' bukan database di memori. Jalankan php artisan config:clear.");
        }

        return parent::setUpTraits();
    }

    /** Test tidak pernah memanggil layanan luar: tanpa respons tiruan, permintaan gagal. */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }
}
