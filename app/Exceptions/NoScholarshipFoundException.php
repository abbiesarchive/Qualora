<?php

namespace App\Exceptions;

/**
 * The AI read the text fine but found no scholarship in it. For the paste flow
 * that is an error to show; for the discovery tool it is a normal answer
 * (e.g. a page that only lists links).
 */
class NoScholarshipFoundException extends GeminiException {}
