<?php

namespace App\Data\Off;

class SoDetailData
{
    public $omsSOId;
    public $customerId;
    public $amount;
    public $voucherType;
    public $voucherCode;
    public $voucherValue;
    public $voucherAmount;
    public $shippingCost;
    public $total;
    /** @var SoItemData[] */
    public $items;

    public function __construct(
        string  $omsSOId,
        int     $customerId,
        float   $amount,
        ?string $voucherType,
        ?string $voucherCode,
        ?float  $voucherValue,
        float   $voucherAmount,
        float   $shippingCost,
        float   $total,
        array   $items
    ) {
        $this->omsSOId       = $omsSOId;
        $this->customerId    = $customerId;
        $this->amount        = $amount;
        $this->voucherType   = $voucherType;
        $this->voucherCode   = $voucherCode;
        $this->voucherValue  = $voucherValue;
        $this->voucherAmount = $voucherAmount;
        $this->shippingCost  = $shippingCost;
        $this->total         = $total;
        $this->items         = $items;
    }
}
