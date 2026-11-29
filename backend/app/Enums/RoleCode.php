<?php

namespace App\Enums;

/**
 * Codes of the rows in the `roles` catalog table.
 */
enum RoleCode: string
{
    case Admin = 'admin';
    case Pharmacist = 'pharmacist';
    case Viewer = 'viewer';
}
