<?php

namespace App\Exceptions;

use DomainException;

/** The receipt exceeds the invoiced quantity and was not explicitly confirmed. */
class OverReceiptException extends DomainException {}
