<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // nenhum teste fala com o Asaas de verdade: chamada sem Http::fake falha na hora
        Http::preventStrayRequests();
    }
}
