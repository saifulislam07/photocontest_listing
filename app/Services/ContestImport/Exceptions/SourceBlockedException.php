<?php

namespace App\Services\ContestImport\Exceptions;

use RuntimeException;

/**
 * The site told us to stop (403, repeated 429, a long Retry-After, or its
 * robots.txt). The importer ends the run and puts the source into cooldown
 * rather than pushing on and getting banned.
 */
class SourceBlockedException extends RuntimeException {}
