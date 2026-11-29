<?php

namespace Tests\Feature;

use App\Events\PetRegistered;
use App\Jobs\LogPetRegistration;
use App\Models\Pet;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PetProjectIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_builds_the_documented_owner_pet_and_tag_relations(): void
    {
        Queue::fake();

        $this->seed();

        $this->assertDatabaseCount('users', 20);
        $this->assertDatabaseCount('tags', 8);
        $this->assertDatabaseCount('pets', 100);

        $pets = Pet::with(['owner', 'tags'])->get();
        $this->assertCount(100, $pets);
        $this->assertTrue($pets->every(
            fn (Pet $pet): bool => $pet->owner !== null
                && $pet->tags->count() >= 1
                && $pet->tags->count() <= 3
        ));
        Queue::assertNothingPushed();
    }

    public function test_pets_endpoint_returns_vaccinated_pets_with_owner_and_tags(): void
    {
        Queue::fake();
        config(['pet.api_key' => 'test-pet-api-key']);

        $owner = User::factory()->create();
        $tag = Tag::factory()->create();
        $vaccinatedPet = Pet::factory()->create([
            'user_id' => $owner->id,
            'is_vaccinated' => true,
        ]);
        $vaccinatedPet->tags()->attach($tag);
        Pet::factory()->create([
            'user_id' => $owner->id,
            'is_vaccinated' => false,
        ]);

        $this->withHeader('LLAVE', 'test-pet-api-key')
            ->getJson('/api/pets')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $vaccinatedPet->id)
            ->assertJsonPath('0.owner.id', $owner->id)
            ->assertJsonPath('0.tags.0.id', $tag->id);
    }

    public function test_store_endpoint_dispatches_registration_event_and_queues_job(): void
    {
        Queue::fake();
        config(['pet.api_key' => 'test-pet-api-key']);

        $owner = User::factory()->create();
        $tag = Tag::factory()->create();
        $observedEvent = null;
        Event::listen(PetRegistered::class, function (PetRegistered $event) use (&$observedEvent): void {
            $observedEvent = $event;
        });

        $response = $this->withHeader('LLAVE', 'test-pet-api-key')
            ->postJson('/api/pets', [
                'name' => 'Luna Test',
                'age' => 4,
                'breed' => 'Mestizo',
                'color' => 'Café',
                'weight' => 12.5,
                'gender' => 'Hembra',
                'is_vaccinated' => true,
                'birth_date' => '2022-01-15',
                'microchip_number' => 'CHIP-TEST-0001',
                'user_id' => $owner->id,
                'tags' => [$tag->id],
            ]);

        $response->assertCreated()
            ->assertJsonPath('owner.id', $owner->id)
            ->assertJsonPath('tags.0.id', $tag->id);

        $this->assertInstanceOf(PetRegistered::class, $observedEvent);
        $this->assertSame($response->json('id'), $observedEvent->pet->id);
        Queue::assertPushed(LogPetRegistration::class, fn (LogPetRegistration $job): bool =>
            $job->pet->id === $response->json('id')
        );
    }

    public function test_registration_job_writes_a_log_record(): void
    {
        Queue::fake();
        $pet = Pet::factory()->create();
        Log::spy();

        (new LogPetRegistration($pet))->handle();

        Log::shouldHaveReceived('info')->once()->with(
            'Se registró una nueva mascota.',
            [
                'pet_id' => $pet->id,
                'pet_name' => $pet->name,
                'owner_id' => $pet->user_id,
            ]
        );
    }
}
