<?php

namespace Tests\Unit\Services;

use App\Domain\Vehicle\Models\Vehicle;
use App\Domain\Vehicle\Services\VehicleStatusTransitionService;
use PHPUnit\Framework\TestCase;

class VehicleStatusTransitionServiceTest extends TestCase
{
    private VehicleStatusTransitionService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new VehicleStatusTransitionService();
    }

    public function test_planned_can_go_to_in_preparation(): void
    {
        $v = new Vehicle();
        $v->current_status = VehicleStatusTransitionService::STATUS_PLANNED;
        $this->assertTrue($this->svc->canTransition($v, VehicleStatusTransitionService::STATUS_IN_PREPARATION));
    }

    public function test_planned_cannot_skip_to_in_service(): void
    {
        $v = new Vehicle();
        $v->current_status = VehicleStatusTransitionService::STATUS_PLANNED;
        $this->assertFalse($this->svc->canTransition($v, VehicleStatusTransitionService::STATUS_IN_SERVICE));
    }

    public function test_exited_is_terminal(): void
    {
        $v = new Vehicle();
        $v->current_status = VehicleStatusTransitionService::STATUS_EXITED;
        $this->assertTrue($this->svc->isTerminal($v));
        $this->assertEmpty($this->svc->availableTransitions($v));
    }

    public function test_cancelled_is_terminal(): void
    {
        $v = new Vehicle();
        $v->current_status = VehicleStatusTransitionService::STATUS_CANCELLED;
        $this->assertTrue($this->svc->isTerminal($v));
    }

    public function test_cancellation_available_from_any_active_status(): void
    {
        foreach ([
            VehicleStatusTransitionService::STATUS_PLANNED,
            VehicleStatusTransitionService::STATUS_IN_PREPARATION,
            VehicleStatusTransitionService::STATUS_ORDERED,
            VehicleStatusTransitionService::STATUS_AVAILABLE,
        ] as $status) {
            $v = new Vehicle();
            $v->current_status = $status;
            $this->assertTrue(
                $this->svc->canTransition($v, VehicleStatusTransitionService::STATUS_CANCELLED),
                "Cancel should be allowed from {$status}"
            );
        }
    }

    public function test_unknown_target_status_refused(): void
    {
        $v = new Vehicle();
        $v->current_status = VehicleStatusTransitionService::STATUS_PLANNED;
        $this->assertFalse($this->svc->canTransition($v, 'UnknownStatus'));
    }
}
