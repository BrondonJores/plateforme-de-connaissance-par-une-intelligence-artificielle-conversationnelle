<?php

namespace Tests\Unit\Models;

use App\Models\Event;
use PHPUnit\Framework\TestCase;

class EventTest extends TestCase
{
    public function test_it_computes_available_spots_from_preloaded_participants_count(): void
    {
        $event = new Event();
        $event->forceFill([
            'max_participants' => 5,
            'participants_count' => 3,
        ]);

        $this->assertSame(2, $event->available_spots);
        $this->assertFalse($event->isFull());
    }

    public function test_it_marks_an_event_as_full_from_preloaded_participants_count(): void
    {
        $event = new Event();
        $event->forceFill([
            'max_participants' => 5,
            'participants_count' => 5,
        ]);

        $this->assertSame(0, $event->available_spots);
        $this->assertTrue($event->isFull());
    }
}