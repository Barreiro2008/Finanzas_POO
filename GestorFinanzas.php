<?php

declare(strict_types=1);

require_once __DIR__ . '/Movimiento.php';
require_once __DIR__ . '/Presupuesto.php';

/**
 * Controlador principal del sistema de finanzas personales.
 *
 * Aplica encapsulamiento sobre las colecciones internas de movimientos y
 * presupuestos, y polimorfismo al operar sobre instancias de Movimiento
 * (Ingreso y Gasto).
 */
class GestorFinanzas
{
    /** @var Movimiento[] */
    private array $movimientos = [];

    /** @var array<string, Presupuesto> */
    private array $presupuestos = [];

    /**
     * Registra un nuevo movimiento financiero (Ingreso o Gasto).
     */
    public function registrarMovimiento(Movimiento $movimiento): void
    {
        $this->movimientos[] = $movimiento;
    }

    /**
     * Define o actualiza el presupuesto mensual para una categoría.
     */
    public function definirPresupuesto(Presupuesto $presupuesto): void
    {
        $clave = $this->generarClavePresupuesto(
            $presupuesto->getCategoria(),
            $presupuesto->getMes(),
            $presupuesto->getAnio()
        );
        $this->presupuestos[$clave] = $presupuesto;
    }

    /**
     * Calcula la suma acumulada de todos los ingresos registrados.
     */
    public function calcularTotalIngresos(): float
    {
        return $this->sumarPorTipo(TipoMovimiento::INGRESO);
    }

    /**
     * Calcula la suma acumulada de todos los gastos registrados.
     */
    public function calcularTotalGastos(): float
    {
        return $this->sumarPorTipo(TipoMovimiento::GASTO);
    }

    /**
     * Calcula el balance neto usando polimorfismo sobre cada Movimiento.
     */
    public function calcularBalanceNeto(): float
    {
        $balance = 0.0;
        foreach ($this->movimientos as $movimiento) {
            $balance += $movimiento->obtenerImpactoBalance();
        }
        return $balance;
    }

    /**
     * Calcula el gasto total acumulado agrupado por categoría.
     *
     * @return array<string, float>
     */
    public function calcularGastoPorCategoria(): array
    {
        $gastosPorCategoria = [];

        foreach ($this->movimientos as $movimiento) {
            if ($movimiento->getTipo() !== TipoMovimiento::GASTO) {
                continue;
            }

            $categoria = $movimiento->getCategoria();
            if (!isset($gastosPorCategoria[$categoria])) {
                $gastosPorCategoria[$categoria] = 0.0;
            }
            $gastosPorCategoria[$categoria] += $movimiento->getMonto();
        }

        return $gastosPorCategoria;
    }

    /**
     * Calcula el gasto acumulado de una categoría en un mes y año específicos.
     */
    public function calcularGastoCategoriaEnMes(string $categoria, int $mes, int $anio): float
    {
        $categoriaNormalizada = $this->normalizarTexto($categoria);
        $total = 0.0;

        foreach ($this->movimientos as $movimiento) {
            if ($movimiento->getTipo() !== TipoMovimiento::GASTO) {
                continue;
            }

            $fecha = $movimiento->getFecha();
            $mismoMes = (int) $fecha->format('n') === $mes;
            $mismoAnio = (int) $fecha->format('Y') === $anio;
            $mismaCategoria = $this->normalizarTexto($movimiento->getCategoria()) === $categoriaNormalizada;

            if ($mismoMes && $mismoAnio && $mismaCategoria) {
                $total += $movimiento->getMonto();
            }
        }

        return $total;
    }

    /**
     * Verifica qué categorías superaron su límite presupuestado en el mes indicado.
     *
     * @return AlertaPresupuesto[]
     */
    public function verificarPresupuestos(int $mes, int $anio): array
    {
        $alertas = [];

        foreach ($this->presupuestos as $presupuesto) {
            if ($presupuesto->getMes() !== $mes || $presupuesto->getAnio() !== $anio) {
                continue;
            }

            $gasto = $this->calcularGastoCategoriaEnMes(
                $presupuesto->getCategoria(),
                $mes,
                $anio
            );

            if ($gasto > $presupuesto->getLimite()) {
                $alertas[] = new AlertaPresupuesto(
                    $presupuesto->getCategoria(),
                    $gasto,
                    $presupuesto->getLimite()
                );
            }
        }

        return $alertas;
    }

    /**
     * Retorna una copia de la lista de movimientos registrados.
     *
     * @return Movimiento[]
     */
    public function obtenerMovimientos(): array
    {
        return $this->movimientos;
    }

    /**
     * Retorna una copia de los presupuestos definidos.
     *
     * @return Presupuesto[]
     */
    public function obtenerPresupuestos(): array
    {
        return array_values($this->presupuestos);
    }

    private function sumarPorTipo(TipoMovimiento $tipo): float
    {
        $total = 0.0;
        foreach ($this->movimientos as $movimiento) {
            if ($movimiento->getTipo() === $tipo) {
                $total += $movimiento->getMonto();
            }
        }
        return $total;
    }

    private function generarClavePresupuesto(string $categoria, int $mes, int $anio): string
    {
        return $this->normalizarTexto($categoria) . '|' . $mes . '|' . $anio;
    }

    private function normalizarTexto(string $texto): string
    {
        return strtolower(trim($texto));
    }
}
