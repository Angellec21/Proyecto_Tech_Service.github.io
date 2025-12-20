<?php
// Espera las variables: $page (int), $totalPages (int), $baseUrl (string, opcional)
if (!isset($page)) $page = 1;
if (!isset($totalPages)) $totalPages = 1;
if (!isset($baseUrl)) {
    // reconstruir URL manteniendo otros query params excepto page
    $qs = $_GET;
    unset($qs['page']);
    $baseUrl = strtok($_SERVER['REQUEST_URI'], '?');
    if (!empty($qs)) $baseUrl .= '?' . http_build_query($qs) . '&'; else $baseUrl .= '?';
} else {
    // asegurar que termine con & o ?
    if (strpos($baseUrl, '?') === false) $baseUrl .= '?';
    if (substr($baseUrl, -1) !== '&' && substr($baseUrl, -1) !== '?') $baseUrl .= '&';
}

// Si solo hay 1 página, no mostrar
if ($totalPages <= 1) return;

$adj = 2; // páginas a mostrar alrededor
$start = max(1, $page - $adj);
$end = min($totalPages, $page + $adj);
?>

<nav aria-label="Paginación">
  <ul class="pagination pagination-sm justify-content-center my-3">
    <li class="page-item <?php echo $page<=1?'disabled':''; ?>">
      <a class="page-link" href="<?php echo $baseUrl; ?>page=1" aria-label="Primera">«</a>
    </li>
    <li class="page-item <?php echo $page<=1?'disabled':''; ?>">
      <a class="page-link" href="<?php echo $baseUrl; ?>page=<?php echo max(1,$page-1); ?>" aria-label="Anterior">‹</a>
    </li>

    <?php if ($start>1): ?>
      <li class="page-item"><a class="page-link" href="<?php echo $baseUrl; ?>page=1">1</a></li>
      <?php if ($start>2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
    <?php endif; ?>

    <?php for ($i=$start;$i<=$end;$i++): ?>
      <li class="page-item <?php echo $i==$page?'active':''; ?>"><a class="page-link" href="<?php echo $baseUrl; ?>page=<?php echo $i; ?>"><?php echo $i; ?></a></li>
    <?php endfor; ?>

    <?php if ($end<$totalPages): ?>
      <?php if ($end<$totalPages-1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
      <li class="page-item"><a class="page-link" href="<?php echo $baseUrl; ?>page=<?php echo $totalPages; ?>"><?php echo $totalPages; ?></a></li>
    <?php endif; ?>

    <li class="page-item <?php echo $page>=$totalPages?'disabled':''; ?>">
      <a class="page-link" href="<?php echo $baseUrl; ?>page=<?php echo min($totalPages,$page+1); ?>" aria-label="Siguiente">›</a>
    </li>
    <li class="page-item <?php echo $page>=$totalPages?'disabled':''; ?>">
      <a class="page-link" href="<?php echo $baseUrl; ?>page=<?php echo $totalPages; ?>" aria-label="Última">»</a>
    </li>
  </ul>
</nav>
<!-- paginación numérica estándar (sin 'cargar más') -->
