<?php

declare(strict_types=1);

require_once __DIR__ . '/Movimiento.php';
require_once __DIR__ . '/Presupuesto.php';
require_once __DIR__ . '/GestorFinanzas.php';

$pruebasPasadas = 0;
$pruebasFallidas = 0;

function assertIgual(mixed $esperado, mixed $actual, string $nombrePrueba): void
{
    global $pruebasPasadas, $pruebasFallidas;

    if ($esperado === $actual) {
        $pruebasPasadas++;
        echo "[OK] {$nombrePrueba}\n";
        return;
    }

    $pruebasFallidas++;
    echo "[FALLO] {$nombrePrueba} -> Esperado: " . var_export($esperado, true)
        . " | Actual: " . var_export($actual, true) . "\n";
}

function assertVerdadero(bool $condicion, string $nombrePrueba): void
{
    assertIgual(true, $condicion, $nombrePrueba);
}

function assertExcepcion(callable $fn, string $nombrePrueba): void
{
    global $pruebasPasadas, $pruebasFallidas;

    try {
        $fn();
        $pruebasFallidas++;
        echo "[FALLO] {$nombrePrueba} -> Se esperaba una excepción y no se lanzó.\n";
    } catch (InvalidArgumentException) {
        $pruebasPasadas++;
        echo "[OK] {$nombrePrueba}\n";
    }
}

echo "=== Ejecutando pruebas de GestorFinanzas (Integrante 2) ===\n\n";

// 1. Validaciones de montos y límites estrictamente positivos
assertExcepcion(
    fn() => new Ingreso('Salario', 'Pago inválido', 0.0, new DateTimeImmutable('2026-12-01')),
    'Rechaza Ingreso con monto igual a 0'
);

assertExcepcion(
    fn() => new Gasto('Comida', 'Monto negativo', -50.0, new DateTimeImmutable('2026-12-01')),
    'Rechaza Gasto con monto negativo'
);

assertExcepcion(
    fn() => new Presupuesto('Comida', 0.0, 12, 2026),
    'Rechaza Presupuesto con límite igual a 0'
);

// 2. Registro de movimientos y cálculos acumulados
$gestor = new GestorFinanzas();
$gestor->registrarMovimiento(new Ingreso('Salario', 'Nómina diciembre', 3000.0, new DateTimeImmutable('2026-12-01')));
$gestor->registrarMovimiento(new Gasto('Comida', 'Supermercado', 400.0, new DateTimeImmutable('2026-12-02')));
$gestor->registrarMovimiento(new Gasto('Comida', 'Restaurante', 250.0, new DateTimeImmutable('2026-12-05')));
$gestor->registrarMovimiento(new Gasto('Transporte', 'Gasolina', 150.0, new DateTimeImmutable('2026-12-06')));
$gestor->registrarMovimiento(new Gasto('Comida', 'Mes anterior', 100.0, new DateTimeImmutable('2026-11-20')));

assertIgual(3000.0, $gestor->calcularTotalIngresos(), 'Calcula total de ingresos');
assertIgual(900.0, $gestor->calcularTotalGastos(), 'Calcula total de gastos');
assertIgual(2100.0, $gestor->calcularBalanceNeto(), 'Calcula balance neto con polimorfismo');

$gastosPorCategoria = $gestor->calcularGastoPorCategoria();
assertIgual(750.0, $gastosPorCategoria['Comida'] ?? 0.0, 'Calcula gasto acumulado en Comida');
assertIgual(150.0, $gastosPorCategoria['Transporte'] ?? 0.0, 'Calcula gasto acumulado en Transporte');
assertIgual(650.0, $gestor->calcularGastoCategoriaEnMes('Comida', 12, 2026), 'Calcula gasto de Comida solo en diciembre 2026');

// 3. Presupuestos y generación de alertas
$gestor->definirPresupuesto(new Presupuesto('Comida', 500.0, 12, 2026));
$gestor->definirPresupuesto(new Presupuesto('Transporte', 200.0, 12, 2026));

$alertas = $gestor->verificarPresupuestos(12, 2026);
assertIgual(1, count($alertas), 'Genera exactamente 1 alerta (Comida supera límite, Transporte no)');

if (count($alertas) === 1) {
    $alerta = $alertas[0];
    assertIgual('Comida', $alerta->getCategoria(), 'La alerta corresponde a la categoría Comida');
    assertIgual(150.0, $alerta->getExcedente(), 'Calcula excedente de $150.00 sobre el límite');
    $mensaje = $alerta->generarMensaje();
    assertVerdadero(str_contains($mensaje, '650'), 'El mensaje incluye el monto gastado');
    assertVerdadero(str_contains($mensaje, '500'), 'El mensaje incluye el límite definido');
}

// 4. Actualización de presupuesto existente
$gestor->definirPresupuesto(new Presupuesto('Comida', 700.0, 12, 2026));
$alertasDespues = $gestor->verificarPresupuestos(12, 2026);
assertIgual(0, count($alertasDespues), 'Actualizar límite a 700 elimina la alerta de Comida');

echo "\nResumen: {$pruebasPasadas} pasaron, {$pruebasFallidas} fallaron.\n";
exit($pruebasFallidas > 0 ? 1 : 0);
