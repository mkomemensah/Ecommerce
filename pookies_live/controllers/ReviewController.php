<?php
// reviews (the actual code is in ReviewClass)
class ReviewController extends BaseController
{
    public function __construct() { $this->svc = new ReviewClass(); }
}
