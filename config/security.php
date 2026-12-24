<?php

declare(strict_types=1);

return [
    /*
     * When true, nobody on staff can use a panel until they have set up
     * two-step sign-in. When false it is offered on the profile page. Turn it
     * on once the staff know it is coming.
     */
    'require_staff_2fa' => (bool) env('REQUIRE_STAFF_2FA', false),
];
