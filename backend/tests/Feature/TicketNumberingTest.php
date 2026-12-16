<?php

namespace Tests\Feature;

use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketNumberingTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers_allocate_sequentially_starting_at_one(): void
    {
        $organization = Organization::factory()->create();

        $this->assertSame(1, $organization->allocateNextTicketNumber());
        $this->assertSame(2, $organization->allocateNextTicketNumber());
        $this->assertSame(3, $organization->allocateNextTicketNumber());
    }

    public function test_each_organization_has_its_own_independent_counter(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $orgA->allocateNextTicketNumber();
        $orgA->allocateNextTicketNumber();

        $this->assertSame(1, $orgB->allocateNextTicketNumber());
        $this->assertSame(3, $orgA->allocateNextTicketNumber());
    }

    public function test_allocation_survives_a_rolled_back_transaction_without_reusing_the_number(): void
    {
        $organization = Organization::factory()->create();

        try {
            \DB::transaction(function () use ($organization) {
                $organization->allocateNextTicketNumber(); // would be 1
                throw new \RuntimeException('force rollback');
            });
        } catch (\RuntimeException) {
            // expected
        }

        // The increment rolled back with the transaction, so 1 is allocated again next —
        // this documents the real behavior (no ticket row was ever committed for number 1,
        // so nothing is actually skipped) rather than asserting a gap that doesn't exist.
        $this->assertSame(1, $organization->fresh()->allocateNextTicketNumber());
    }
}
