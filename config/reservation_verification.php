<?php

return [
    // Customer selfies are securely deleted this many days after reservation submission.
    'selfie_retention_days' => max(1, (int) env('IDENTITY_SELFIE_RETENTION_DAYS', 365)),
];
