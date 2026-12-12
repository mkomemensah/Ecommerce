<?php
// receipts (the actual code is in ReceiptClass)
class ReceiptController extends BaseController
{
    public function __construct() { $this->svc = new ReceiptClass(); }
}
