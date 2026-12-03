<?php

require_once __DIR__ . '/Movimiento.php';
require_once __DIR__ . '/Presupuesto.php';

class GestorFinanzas
{
    private array $movimientos = [];
    private array $presupuestos = [];

    public function registrarMovimiento(Movimiento $movimiento): void
    {
        $this->movimientos[] = $movimiento;
    }

    public function definirPresupuesto(Presupuesto $presupuesto): void
    {
        $clave = strtolower(trim($presupuesto->getCategoria())) . '|' . $presupuesto->getMes() . '|' . $presupuesto->getAnio();
        $this->presupuestos[$clave] = $presupuesto;
    }

    public function calcularTotalIngresos(): float
    {
        $total = 0.0;
        foreach ($this->movimientos as $movimiento) {
            if ($movimiento->getTipo() === TipoMovimiento::INGRESO) {
                $total += $movimiento->getMonto();
            }
        }
        return $total;
    }

    public function calcularTotalGastos(): float
    {
        $total = 0.0;
        foreach ($this->movimientos as $movimiento) {
            if ($movimiento->getTipo() === TipoMovimiento::GASTO) {
                $total += $movimiento->getMonto();
            }
        }
        return $total;
    }

    public function calcularBalanceNeto(): float
    {
        $balance = 0.0;
        foreach ($this->movimientos as $movimiento) {
            // Polimorfismo: cada objeto (Ingreso o Gasto) suma o resta según su clase
            $balance += $movimiento->obtenerImpactoBalance();
        }
        return $balance;
    }

    public function calcularGastoPorCategoria(): array
    {
        $gastos = [];

        foreach ($this->movimientos as $movimiento) {
            if ($movimiento->getTipo() === TipoMovimiento::GASTO) {
                $categoria = $movimiento->getCategoria();
                if (!isset($gastos[$categoria])) {
                    $gastos[$categoria] = 0.0;
                }
                $gastos[$categoria] += $movimiento->getMonto();
            }
        }

        return $gastos;
    }

    public function calcularGastoCategoriaEnMes(string $categoria, int $mes, int $anio): float
    {
        $total = 0.0;
        $categoriaBuscada = strtolower(trim($categoria));

        foreach ($this->movimientos as $movimiento) {
            if ($movimiento->getTipo() === TipoMovimiento::GASTO) {
                $timestamp = strtotime($movimiento->getFecha());
                if ($timestamp === false) {
                    continue;
                }
                $mesMovimiento = (int) date('n', $timestamp);
                $anioMovimiento = (int) date('Y', $timestamp);
                $categoriaMovimiento = strtolower(trim($movimiento->getCategoria()));

                if ($mesMovimiento === $mes && $anioMovimiento === $anio && $categoriaMovimiento === $categoriaBuscada) {
                    $total += $movimiento->getMonto();
                }
            }
        }

        return $total;
    }

    public function verificarPresupuestos(int $mes, int $anio): array
    {
        $alertas = [];

        foreach ($this->presupuestos as $presupuesto) {
            if ($presupuesto->getMes() === $mes && $presupuesto->getAnio() === $anio) {
                $gasto = $this->calcularGastoCategoriaEnMes($presupuesto->getCategoria(), $mes, $anio);

                if ($gasto > $presupuesto->getLimite()) {
                    $alertas[] = new AlertaPresupuesto(
                        $presupuesto->getCategoria(),
                        $gasto,
                        $presupuesto->getLimite()
                    );
                }
            }
        }

        return $alertas;
    }

    public function obtenerMovimientos(): array
    {
        return $this->movimientos;
    }
}
