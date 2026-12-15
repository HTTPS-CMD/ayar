<?php

namespace App\Shop;

use RuntimeException;

/** The market moved more than lock.max_move during the price lock; the customer must see new prices. */
class PriceMovedException extends RuntimeException {}
