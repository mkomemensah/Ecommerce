<?php
// paystack payments (the actual code is in PaymentClass)
class PaymentController extends BaseController
{
    public function __construct() { $this->svc = new PaymentClass(); }
}
