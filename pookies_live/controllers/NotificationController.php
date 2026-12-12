<?php
// emails we've sent / failed (the actual code is in NotificationClass)
class NotificationController extends BaseController
{
    public function __construct() { $this->svc = new NotificationClass(); }
}
