<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use SensitiveParameter;

class ResetPasswordQueued extends ResetPassword implements ShouldQueue
{
    use Queueable;

    public function __construct(#[SensitiveParameter] string $token)
    {
        parent::__construct($token);
    }
}
