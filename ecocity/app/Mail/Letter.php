<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;

class Letter extends Mailable
{
    use Queueable;

    public function __construct(public string $heading, public string $text) {}

    public function build()
    {
        return $this->subject($this->heading)->view('letter');
    }
}
