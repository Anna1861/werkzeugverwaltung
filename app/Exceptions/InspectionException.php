<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Prüfung kann fachlich nicht erfasst werden (Meldung ist für Benutzer gedacht).
 */
class InspectionException extends RuntimeException {}
