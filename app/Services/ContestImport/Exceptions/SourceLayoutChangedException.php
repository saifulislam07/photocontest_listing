<?php

namespace App\Services\ContestImport\Exceptions;

use RuntimeException;

/**
 * The page no longer looks like the parser expects (no cards, or most cards
 * missing their deadline or link) — the site's HTML has probably changed.
 * The run stops so broken data never reaches the site; the parser needs
 * updating.
 */
class SourceLayoutChangedException extends RuntimeException {}
