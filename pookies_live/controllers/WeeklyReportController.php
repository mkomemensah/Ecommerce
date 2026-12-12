<?php
// weekly report emails (the actual code is in WeeklyReportClass)
class WeeklyReportController extends BaseController
{
    public function __construct() { $this->svc = new WeeklyReportClass(); }
}
