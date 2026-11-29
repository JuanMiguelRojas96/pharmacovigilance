<?php

namespace App\Enums\Alert;

/**
 * Codes of the rows in the `alert_channels` catalog table.
 */
enum AlertChannelCode: string
{
    case Email = 'email';
    case Sms = 'sms';
}
