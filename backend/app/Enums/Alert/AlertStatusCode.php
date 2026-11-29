<?php

namespace App\Enums\Alert;

/**
 * Codes of the rows in the `alert_statuses` catalog table.
 */
enum AlertStatusCode: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Failed = 'failed';
}
