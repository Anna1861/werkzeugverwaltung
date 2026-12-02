<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Fachlich ungültiger Ausleih-Vorgang (Meldung ist für Benutzer gedacht).
 */
class LoanException extends RuntimeException {}
