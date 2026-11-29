<?php

namespace App\Enums;

/**
 * Codes of the rows in the `alert_channels` catalog table.
 */
enum AlertChannelCode: string
{
    case Email = 'email';
    case Sms = 'sms';
}
