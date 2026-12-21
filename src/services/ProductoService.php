<?php

declare(strict_types=1);

// CAPA: SERVICIO del CRUD de ejemplo (reglas de negocio). No sabe nada de HTTP ni de HTML:
// recibe arrays y devuelve arrays. Usa dos repositorios: productos y categorias.
class ProductoService
{
  public function __construct(
    private readonly ProductoRepository $productos,
    private readonly CategoriaRepository $categorias,
  ) {}

  // Categorias para el <select> de los formularios.
  public function categorias(): array
  {
    return $this->categorias->listar();
  }

  // Lista + total, para mostrar "Mostrando X de Y modulos".
  public function listar(?int $limit): array
  {
    return [
      "productos" => $this->productos->listar($limit),
      "totalDisponible" => $this->productos->contarDisponibles(),
    ];
  }

  // Detalle con el nombre de la categoria. El repositorio devuelve false si no existe;
  // aca se traduce a null para que el controlador responda 404.
  public function obtener(int $id): array|null
  {
    $producto = $this->productos->buscarConCategoria($id);

    return $producto === false ? null : $producto;
  }

  // Fila sola de productos (sin JOIN) para rellenar el formulario de edicion.
  public function obtenerParaEditar(int $id): array|null
  {
    $producto = $this->productos->buscarPorId($id);

    return $producto === false ? null : $producto;
  }

  // VALIDACION DEL LADO DEL SERVIDOR (la del navegador, "required", se puede saltear).
  // Devuelve [errores, valores limpios]:
  //   nombre obligatorio (sin espacios a los costados); precio numero >= 0; stock numero >= 0 (se guarda entero);
  //   categoria opcional, pero si viene tiene que ser un numero; disponible = checkbox marcado o no.
  // Los valores se convierten al tipo correcto (float, int, bool) antes de ir a la base.
  public function validar(array $data): array
  {
    $errores = [];

    $nombre = trim((string) ($data["nombre"] ?? ""));
    $precio = $data["precio"] ?? "";
    $stock = $data["stock"] ?? "";
    $categoriaIdRaw = $data["categoria_id"] ?? "";
    $descripcion = trim((string) ($data["descripcion"] ?? ""));
    $disponible = !empty($data["disponible"]);

    if ($nombre === "") {
      $errores[] = "El nombre es obligatorio.";
    }

    if ($precio === "" || $precio === null || !is_numeric($precio) || (float) $precio < 0) {
      $errores[] = "El precio debe ser un número válido mayor o igual a 0.";
    }

    if ($stock === "" || $stock === null || !is_numeric($stock) || (int) $stock < 0) {
      $errores[] = "El stock debe ser un número entero mayor o igual a 0.";
    }

    $categoriaId = null;
    if ($categoriaIdRaw !== "" && $categoriaIdRaw !== null) {
      if (!is_numeric($categoriaIdRaw)) {
        $errores[] = "La categoría seleccionada no es válida.";
      } else {
        $categoriaId = (int) $categoriaIdRaw;
      }
    }

    $valores = [
      "nombre" => $nombre,
      "precio" => $precio !== "" && $precio !== null && is_numeric($precio) ? (float) $precio : 0,
      "stock" => $stock !== "" && $stock !== null && is_numeric($stock) ? (int) $stock : 0,
      "categoria_id" => $categoriaId,
      "descripcion" => $descripcion,
      "disponible" => $disponible,
    ];

    return [$errores, $valores];
  }

  // Valida y, si no hay errores, inserta. Devuelve el id nuevo para redirigir al detalle.
  public function crear(array $data): array
  {
    [$errores, $valores] = $this->validar($data);

    if (!empty($errores)) {
      return ["errores" => $errores, "id" => null];
    }

    return ["errores" => [], "id" => $this->productos->crear($valores)];
  }

  // Primero verifica que exista (404), despues valida (422) y recien ahi guarda.
  public function actualizar(int $id, array $data): array
  {
    if (!$this->productos->existe($id)) {
      return ["errores" => [], "notFound" => true];
    }

    [$errores, $valores] = $this->validar($data);

    if (!empty($errores)) {
      return ["errores" => $errores, "notFound" => false];
    }

    $this->productos->actualizar($id, $valores);

    return ["errores" => [], "notFound" => false];
  }

  // true si borro una fila, false si el id no existia.
  public function eliminar(int $id): bool
  {
    return $this->productos->eliminar($id);
  }
}
