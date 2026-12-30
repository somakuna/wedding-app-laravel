<?php

namespace Tests\Feature;

use App\Exceptions\OccupiedTablesException;
use App\Models\Guest;
use App\Models\Rsvp;
use App\Models\User;
use App\Models\WeddingTable;
use App\Services\SeatingService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeatingTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/admin/plan-stolova/api';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_guest_is_assigned_moved_and_unassigned(): void
    {
        [$a, $b] = WeddingTable::factory(2)->create();
        $guest = Guest::factory()->create();

        $this->putJson(self::API."/guests/{$guest->id}", ['table_id' => $a->id])->assertOk()->assertJsonPath('guest.table_id', $a->id);
        $this->putJson(self::API."/guests/{$guest->id}", ['table_id' => $b->id])->assertOk();
        $this->assertSame($b->id, $guest->refresh()->wedding_table_id);

        $this->putJson(self::API."/guests/{$guest->id}", ['table_id' => null])->assertOk();
        $this->assertNull($guest->refresh()->wedding_table_id);
    }

    public function test_full_table_requires_confirmation(): void
    {
        $table = WeddingTable::factory()->create(['capacity' => 1]);
        Guest::factory()->create(['wedding_table_id' => $table->id]);
        $guest = Guest::factory()->create();
        $url = self::API."/guests/{$guest->id}";

        $this->putJson($url, ['table_id' => $table->id])->assertConflict()->assertJsonPath('code', 'over_capacity');
        $this->assertNull($guest->refresh()->wedding_table_id);

        $this->putJson($url, ['table_id' => $table->id, 'allow_over_capacity' => true])->assertOk();
        $this->assertSame(2, $table->guests()->count());
    }

    public function test_declined_guest_cannot_be_seated(): void
    {
        $table = WeddingTable::factory()->create();
        $guest = Guest::factory()->for(Rsvp::factory()->declined())->create();

        $this->putJson(self::API."/guests/{$guest->id}", ['table_id' => $table->id])->assertUnprocessable();
        $this->getJson(self::API)->assertOk()->assertJsonCount(0, 'guests');
    }

    public function test_table_position_and_details_are_saved(): void
    {
        $table = WeddingTable::factory()->create();

        $this->patchJson(self::API."/tables/{$table->id}", ['position_x' => 0.25, 'position_y' => 0.75])->assertOk();
        $this->patchJson(self::API."/tables/{$table->id}", ['number' => 12, 'name' => 'Obitelj', 'shape' => 'rectangular', 'capacity' => 10, 'rotation' => 90])->assertOk();

        $table->refresh();
        $this->assertSame([0.25, 0.75, 12, 'Obitelj', 'rectangular', 10, 90], [
            $table->position_x, $table->position_y, $table->number, $table->name, $table->shape->value, $table->capacity, $table->rotation,
        ]);
    }

    public function test_invalid_table_data_is_rejected(): void
    {
        [$a, $b] = WeddingTable::factory(2)->create();

        $this->patchJson(self::API."/tables/{$a->id}", ['number' => $b->number])->assertUnprocessable()->assertJsonValidationErrors('number');
        $this->patchJson(self::API."/tables/{$a->id}", ['position_x' => 1.2])->assertUnprocessable();
        $this->patchJson(self::API."/tables/{$a->id}", ['capacity' => 0])->assertUnprocessable();
    }

    public function test_capacity_below_occupancy_requires_confirmation(): void
    {
        $table = WeddingTable::factory()->create(['capacity' => 4]);
        Guest::factory(3)->create(['wedding_table_id' => $table->id]);

        $this->patchJson(self::API."/tables/{$table->id}", ['capacity' => 2])->assertConflict();
        $this->patchJson(self::API."/tables/{$table->id}", ['capacity' => 2, 'allow_over_capacity' => true])->assertOk();
        $this->assertSame(2, $table->refresh()->capacity);
    }

    public function test_deleting_table_keeps_guests_and_can_be_undone(): void
    {
        $table = WeddingTable::factory()->create(['number' => 7]);
        $guests = Guest::factory(2)->create(['wedding_table_id' => $table->id]);

        $this->deleteJson(self::API."/tables/{$table->id}")->assertNoContent();
        $this->assertSame(2, Guest::whereNull('wedding_table_id')->count());

        $this->postJson(self::API.'/tables', ['number' => 7, 'capacity' => 8, 'guest_ids' => $guests->pluck('id')->all()])
            ->assertCreated()->assertJsonCount(2, 'guest_ids');
        $this->assertSame(2, WeddingTable::sole()->guests()->count());
    }

    public function test_increasing_table_count_creates_numbered_tables_with_default_capacity(): void
    {
        app(Settings::class)->set(['default_table_capacity' => 10]);
        WeddingTable::factory()->create(['number' => 2, 'capacity' => 6]);

        app(SeatingService::class)->resizeTo(4);

        $this->assertSame([1, 2, 3, 4], WeddingTable::orderBy('number')->pluck('number')->all());
        $this->assertSame([10, 6, 10, 10], WeddingTable::orderBy('number')->pluck('capacity')->all());
    }

    public function test_generated_tables_do_not_share_positions(): void
    {
        app(SeatingService::class)->resizeTo(config('wedding.max_tables'));

        $this->assertSame(60, WeddingTable::all()->unique(fn ($t) => "{$t->position_x}|{$t->position_y}")->count());
    }

    public function test_decreasing_table_count_removes_empty_tables_first(): void
    {
        $service = app(SeatingService::class);
        $service->resizeTo(4);
        $guest = Guest::factory()->create(['wedding_table_id' => WeddingTable::firstWhere('number', 4)->id]);

        $service->resizeTo(2);
        $this->assertSame([1, 4], WeddingTable::orderBy('number')->pluck('number')->all());

        try {
            $service->resizeTo(0);
            $this->fail('Uklanjanje stola s gostima mora tražiti potvrdu.');
        } catch (OccupiedTablesException $e) {
            $this->assertSame([4], $e->tables->pluck('number')->all());
        }
        $this->assertSame(2, WeddingTable::count());

        $service->resizeTo(0, removeOccupied: true);
        $this->assertSame(0, WeddingTable::count());
        $this->assertNull($guest->refresh()->wedding_table_id);
    }
}
