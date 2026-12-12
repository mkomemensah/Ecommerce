<?php
// coupons (the actual code is in CouponClass)
class CouponController extends BaseController
{
    public function __construct() { $this->svc = new CouponClass(); }
}
