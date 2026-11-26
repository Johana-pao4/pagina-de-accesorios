<?php
declare(strict_types=1);

/**
 * Ruta obsoleta: el panel POS se sirve desde /sistema_movil/index.php.
 * Se conserva este archivo como redirección para no romper enlaces antiguos.
 */
header('Location: /sistema_movil/index.php', true, 302);
exit;
