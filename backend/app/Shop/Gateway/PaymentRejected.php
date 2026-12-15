<?php

namespace App\Shop\Gateway;

use RuntimeException;

/** The gateway answered clearly: this payment was not made (cancelled, wrong amount, failed card…). */
class PaymentRejected extends RuntimeException {}
