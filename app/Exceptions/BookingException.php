<?php

namespace App\Exceptions;

use DomainException;

/** A booking rule was broken (sold out, wrong status, date in the past…). Safe to show to the user. */
class BookingException extends DomainException {}
