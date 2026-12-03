<?php

require_once __DIR__ . '/Movimiento.php';
require_once __DIR__ . '/Presupuesto.php';
require_once __DIR__ . '/GestorFinanzas.php';

echo "=== Pruebas del Sistema de Finanzas (Integrante 2) ===\n\n";

// 1. Probar que no acepte montos ni límites en 0 o negativos
try {
    new Ingreso('Salario', 'Prueba inválida', 0, new DateTimeImmutable('2026-12-01'));
    echo "[FALLO] Debió rechazar el monto 0\n";
} catch (InvalidArgumentException $e) {
    echo "[OK] Rechazó monto inválido: " . $e->getMessage() . "\n";
}

try {
    new Presupuesto('Comida', -100, 12, 2026);
    echo "[FALLO] Debió rechazar el límite negativo\n";
} catch (InvalidArgumentException $e) {
    echo "[OK] Rechazó límite inválido: " . $e->getMessage() . "\n";
}

// 2. Registrar ingresos y gastos
$gestor = new GestorFinanzas();
$gestor->registrarMovimiento(new Ingreso('Salario', 'Pago diciembre', 3000, new DateTimeImmutable('2026-12-01')));
$gestor->registrarMovimiento(new Gasto('Comida', 'Mercado', 400, new DateTimeImmutable('2026-12-02')));
$gestor->registrarMovimiento(new Gasto('Comida', 'Almuerzo', 250, new DateTimeImmutable('2026-12-05')));
$gestor->registrarMovimiento(new Gasto('Transporte', 'Gasolina', 150, new DateTimeImmutable('2026-12-06')));

// 3. Revisar cálculos acumulados
$totalIngresos = $gestor->calcularTotalIngresos();
$totalGastos = $gestor->calcularTotalGastos();
$balanceNeto = $gestor->calcularBalanceNeto();
$gastosPorCategoria = $gestor->calcularGastoPorCategoria();

echo "\n--- Resumen Financiero ---\n";
echo "Total ingresos: $" . $totalIngresos . " (esperado: 3000)\n";
echo "Total gastos: $" . $totalGastos . " (esperado: 800)\n";
echo "Balance neto: $" . $balanceNeto . " (esperado: 2200)\n";

echo "\n--- Gasto por categoría ---\n";
foreach ($gastosPorCategoria as $categoria => $monto) {
    echo "- " . $categoria . ": $" . $monto . "\n";
}

// 4. Definir presupuestos y verificar alertas
$gestor->definirPresupuesto(new Presupuesto('Comida', 500, 12, 2026));      // Se pasa (650 > 500)
$gestor->definirPresupuesto(new Presupuesto('Transporte', 200, 12, 2026));  // No se pasa (150 <= 200)

$alertas = $gestor->verificarPresupuestos(12, 2026);

echo "\n--- Alertas de Presupuesto ---\n";
if (empty($alertas)) {
    echo "No hay categorías excedidas.\n";
} else {
    foreach ($alertas as $alerta) {
        echo $alerta->generarMensaje() . "\n";
    }
}
