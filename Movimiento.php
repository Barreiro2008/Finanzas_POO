<?php

enum TipoMovimiento: string
{
    case INGRESO = 'Ingreso';
    case GASTO = 'Gasto';
}

abstract class Movimiento
{
    protected string $categoria;
    protected string $descripcion;
    protected float $monto;
    protected string $fecha;

    public function __construct(string $categoria, string $descripcion, float $monto, string $fecha)
    {
        if ($categoria === '' || $descripcion === '') {
            throw new InvalidArgumentException('La categoría y la descripción no pueden estar vacías.');
        }
        if ($monto <= 0) {
            throw new InvalidArgumentException('El monto debe ser mayor a cero.');
        }

        $this->categoria = $categoria;
        $this->descripcion = $descripcion;
        $this->monto = $monto;
        $this->fecha = $fecha;
    }

    public function getCategoria(): string
    {
        return $this->categoria;
    }

    public function getDescripcion(): string
    {
        return $this->descripcion;
    }

    public function getMonto(): float
    {
        return $this->monto;
    }

    public function getFecha(): string
    {
        return $this->fecha;
    }

    abstract public function getTipo(): TipoMovimiento;

    abstract public function obtenerImpactoBalance(): float;
}

class Ingreso extends Movimiento
{
    public function getTipo(): TipoMovimiento
    {
        return TipoMovimiento::INGRESO;
    }

    public function obtenerImpactoBalance(): float
    {
        return $this->monto;
    }
}

class Gasto extends Movimiento
{
    public function getTipo(): TipoMovimiento
    {
        return TipoMovimiento::GASTO;
    }

    public function obtenerImpactoBalance(): float
    {
        return -$this->monto;
    }
}