<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Enums;

/** Single-use tickets of customer login (identity.customer_auth_tickets). */
enum CustomerTicketType: string
{
    // Email link: confirms the email before the first email + password login (24 h).
    case EmailVerify = 'email_verify';
    // Email link: set a new password (30 min).
    case PasswordReset = 'password_reset';
    // Google account not known yet: the app verifies a mobile number with this ticket (15 min).
    case GoogleLink = 'google_link';
}
