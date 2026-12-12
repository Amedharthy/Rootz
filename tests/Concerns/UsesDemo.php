<?php

namespace Tests\Concerns;

use App\Models\Batch;
use App\Support\Demo\DemoDatabase;
use Illuminate\Testing\TestResponse;

/** Switches the demo on, seeds it, and makes requests with the shared login. */
trait UsesDemo
{
    protected function enableDemo(): void
    {
        config([
            'demo.enabled' => true,
            'demo.username' => 'guest',
            'demo.password' => 'correct-horse-battery',
            'demo.public_batch_enabled' => true,
            'demo.public_url' => 'https://rootz.om',
        ]);
    }

    protected function seedDemo(): void
    {
        $this->enableDemo();
        DemoDatabase::reset();
    }

    protected function asGuest(string $password = 'correct-horse-battery', string $username = 'guest'): static
    {
        return $this->withBasicAuth($username, $password);
    }

    protected function batch(string $code): Batch
    {
        return Batch::where('code', $code)->firstOrFail();
    }

    protected function props(TestResponse $response): array
    {
        return $response->viewData('page')['props'];
    }
}
