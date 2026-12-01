<?php

namespace Supermercados\Exceptions;

use RuntimeException;

/** Raíz común: quien consume el paquete puede capturarlo todo con una sola clase. */
abstract class SupermercadosException extends RuntimeException {}
