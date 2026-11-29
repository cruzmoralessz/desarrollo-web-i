<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CheckSecretKeyTest extends TestCase
{
    public function test_requests_are_denied_when_the_key_is_not_configured(): void
    {
        config(['pet.api_key' => '']);

        $this->withHeader('LLAVE', 'test-key')
            ->getJson('/api/pets')
            ->assertUnauthorized();
    }

    public function test_requests_with_an_incorrect_key_are_denied(): void
    {
        config(['pet.api_key' => 'expected-test-key']);

        $this->withHeader('LLAVE', 'wrong-test-key')
            ->getJson('/api/pets')
            ->assertUnauthorized();
    }

    public function test_a_matching_configured_key_allows_the_request(): void
    {
        config(['pet.api_key' => 'expected-test-key']);

        Route::get('/_test/pet-secret-key', fn () => response()->json(['status' => 'ok']))
            ->middleware('llave.secreta');

        $this->withHeader('LLAVE', 'expected-test-key')
            ->getJson('/_test/pet-secret-key')
            ->assertOk()
            ->assertJson(['status' => 'ok']);
    }
}
