<?php

namespace App\Data\Off;

class SoItemData
{
    public $productId;
    public $qtyOrdered;
    public $price;
    public $amount;
    public $taxValue;
    public $taxAmount;
    public $discountValue;
    public $discountAmount;
    public $total;

    public function __construct(
        int   $productId,
        int   $qtyOrdered,
        float $price,
        float $amount,
        float $taxValue,
        float $taxAmount,
        float $discountValue,
        float $discountAmount,
        float $total
    ) {
        $this->productId      = $productId;
        $this->qtyOrdered     = $qtyOrdered;
        $this->price          = $price;
        $this->amount         = $amount;
        $this->taxValue       = $taxValue;
        $this->taxAmount      = $taxAmount;
        $this->discountValue  = $discountValue;
        $this->discountAmount = $discountAmount;
        $this->total          = $total;
    }
}
