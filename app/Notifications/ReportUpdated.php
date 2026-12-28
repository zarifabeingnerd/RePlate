<?php

namespace App\Notifications;

use App\Models\FraudReport;

class ReportUpdated extends ReplateNotification
{
    protected bool $sms = false;

    public function __construct(public FraudReport $report) {}

    public function title(): string
    {
        return 'Report '.$this->report->status->label();
    }

    public function body(): string
    {
        return 'Your report #'.$this->report->id.' is now '.strtolower($this->report->status->label()).'.'.($this->report->resolution_notes ? ' '.$this->report->resolution_notes : '');
    }

    public function url(): ?string
    {
        return route('reports.index');
    }

    public function icon(): string
    {
        return 'flag';
    }
}
