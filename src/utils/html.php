<?php

/**
 * Escapa texto antes de ponerlo en el HTML: < > & " ' pasan a ser texto y no etiquetas.
 * Evita XSS (que alguien guarde un nombre con <script> y se ejecute en el navegador de otro).
 */
function html(?string $text = null): string
{
  return htmlspecialchars($text ?? "", ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}
