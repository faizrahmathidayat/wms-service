<?php

namespace App\Data\Off;

use App\Http\Requests\Off\CreateOffAssessmentRequest;

class CreateOffAssessmentData
{
    /** @var int */
    public $warehouseId;
    /** @var string */
    public $assessmentDate;
    /** @var int */
    public $staffPresent;
    /** @var int */
    public $driversPresent;
    /** @var string[] */
    public $soIds;
    /** @var array<array{items: array<array{product_id: int, qty: int}>}> */
    public $estimasi;

    public function __construct(
        int    $warehouseId,
        string $assessmentDate,
        int    $staffPresent,
        int    $driversPresent,
        array  $soIds,
        array  $estimasi
    ) {
        $this->warehouseId    = $warehouseId;
        $this->assessmentDate = $assessmentDate;
        $this->staffPresent   = $staffPresent;
        $this->driversPresent = $driversPresent;
        $this->soIds          = $soIds;
        $this->estimasi       = $estimasi;
    }

    public static function fromRequest(CreateOffAssessmentRequest $request): self
    {
        return new self(
            (int) $request->input('warehouse_id'),
            $request->input('assessment_date'),
            (int) $request->input('staff_present'),
            (int) $request->input('drivers_present'),
            $request->input('so_ids', []),
            $request->input('estimasi', [])
        );
    }
}
