<?php

namespace App\Services\Routing;

use RuntimeException;

/**
 * The routing server did not answer, or this site has asked it enough for the moment.
 */
final class RouteUnavailable extends RuntimeException {}
