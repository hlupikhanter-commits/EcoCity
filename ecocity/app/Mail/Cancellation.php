<?php

namespace App\Mail;

use Illuminate\Contracts\Queue\ShouldQueue;

class Cancellation extends Letter implements ShouldQueue {}
