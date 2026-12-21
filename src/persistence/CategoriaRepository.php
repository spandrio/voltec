<?php

declare(strict_types=1);

// CAPA: PERSISTENCIA. SQL de la tabla categorias (solo lectura).
class CategoriaRepository
{
  public function __construct(private readonly Database $database) {}

  // Todas las categorias ordenadas por nombre, para los <select>. No recibe datos de afuera.
  public function listar(): array
  {
    return $this->database->getConnection()
      ->query("SELECT id, nombre FROM categorias ORDER BY nombre")
      ->fetchAll();
  }
}
