<?php

return [
    // Smallest amount a member can request, in their wallet currency.
    'minimum_amount' => (float) env('WITHDRAWAL_MINIMUM_AMOUNT', 0),

    // Inbox that is emailed when a member submits a withdrawal request.
    'admin_email' => env('WITHDRAWAL_ADMIN_EMAIL'),
];
