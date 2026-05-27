<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = require __DIR__ . '/../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    protected function tearDown(): void
    {
        // wipe test db
        try {
            \DB::connection('mongodb')->getMongoClient()
                ->selectDatabase(env('MONGO_DB_DATABASE', 'smartinvoice_test'))
                ->drop();
        } catch (\Throwable $e) {}
        parent::tearDown();
    }
}
