<?php

namespace App\Exceptions;

use Illuminate\Http\RedirectResponse;
use RuntimeException;

/**
 * A booking or status change was refused by a business rule. The message is
 * written for the end user and is safe to display.
 */
class SchedulingException extends RuntimeException
{
    public function render(): RedirectResponse
    {
        return back()->withInput()->with('error', $this->getMessage());
    }
}
