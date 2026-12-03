<?php

require_once __DIR__ . '/Movimiento.php';
require_once __DIR__ . '/Presupuesto.php';
require_once __DIR__ . '/GestorFinanzas.php';

session_start();

function cargarDatosEjemplo(GestorFinanzas $gestor): void
{
    $anio = (int) date('Y');
    $mes = (int) date('n');
    $prefijoFecha = date('Y-m-');

    $gestor->registrarMovimiento(new Ingreso('Salario', 'Nómina mensual', 3000, $prefijoFecha . '01'));
    $gestor->registrarMovimiento(new Ingreso('Freelance', 'Proyecto web', 500, $prefijoFecha . '05'));
    $gestor->registrarMovimiento(new Gasto('Comida', 'Supermercado', 450, $prefijoFecha . '02'));
    $gestor->registrarMovimiento(new Gasto('Comida', 'Restaurante', 200, $prefijoFecha . '06'));
    $gestor->registrarMovimiento(new Gasto('Transporte', 'Gasolina y bus', 150, $prefijoFecha . '04'));
    $gestor->registrarMovimiento(new Gasto('Ocio', 'Cine y suscripciones', 100, $prefijoFecha . '07'));

    $gestor->definirPresupuesto(new Presupuesto('Comida', 500, $mes, $anio));
    $gestor->definirPresupuesto(new Presupuesto('Transporte', 250, $mes, $anio));
    $gestor->definirPresupuesto(new Presupuesto('Ocio', 150, $mes, $anio));
}

if (!isset($_SESSION['gestor'])) {
    $_SESSION['gestor'] = new GestorFinanzas();
    cargarDatosEjemplo($_SESSION['gestor']);
}
$gestor = $_SESSION['gestor'];

function e(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

function dinero(float $valor): string
{
    return '$' . number_format($valor, 2);
}

function validarFecha(string $fecha): void
{
    $partes = explode('-', $fecha);
    if (count($partes) !== 3 || !checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0])) {
        throw new InvalidArgumentException('La fecha no es válida. Use el formato AAAA-MM-DD.');
    }
}

function validarMes(int $mes): void
{
    if ($mes < 1 || $mes > 12) {
        throw new InvalidArgumentException('El mes debe estar entre 1 y 12.');
    }
}

// ---------- Procesar formularios (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'movimiento') {
            $tipo = $_POST['tipo'] ?? '';
            $categoria = trim($_POST['categoria'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $monto = (float) ($_POST['monto'] ?? 0);
            $fecha = trim($_POST['fecha'] ?? '');

            validarFecha($fecha);

            if ($tipo === 'ingreso') {
                $gestor->registrarMovimiento(new Ingreso($categoria, $descripcion, $monto, $fecha));
                $_SESSION['flash'] = ['ok', 'Ingreso registrado correctamente.'];
            } elseif ($tipo === 'gasto') {
                $gestor->registrarMovimiento(new Gasto($categoria, $descripcion, $monto, $fecha));
                $_SESSION['flash'] = ['ok', 'Gasto registrado correctamente.'];
            } else {
                throw new InvalidArgumentException('Tipo de movimiento no válido.');
            }
        } elseif ($accion === 'presupuesto') {
            $categoria = trim($_POST['categoria'] ?? '');
            $limite = (float) ($_POST['limite'] ?? 0);
            $mes = (int) ($_POST['mes'] ?? 0);
            $anio = (int) ($_POST['anio'] ?? 0);

            $gestor->definirPresupuesto(new Presupuesto($categoria, $limite, $mes, $anio));
            $_SESSION['flash'] = ['ok', 'Presupuesto definido correctamente.'];
        } elseif ($accion === 'reiniciar') {
            $_SESSION['gestor'] = new GestorFinanzas();
            $_SESSION['flash'] = ['ok', 'Datos reiniciados.'];
        } elseif ($accion === 'ejemplo') {
            $nuevoGestor = new GestorFinanzas();
            cargarDatosEjemplo($nuevoGestor);
            $_SESSION['gestor'] = $nuevoGestor;
            $_SESSION['flash'] = ['ok', 'Datos de ejemplo cargados.'];
        }
    } catch (InvalidArgumentException $e) {
        $_SESSION['flash'] = ['error', $e->getMessage()];
    }

    header('Location: index.php');
    exit;
}

// ---------- Mensaje de la acción anterior ----------
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// ---------- Verificar alertas (GET) ----------
$alertas = null;
$errorAlertas = '';
$mesAlertas = (int) ($_GET['mes'] ?? date('n'));
$anioAlertas = (int) ($_GET['anio'] ?? date('Y'));

if (isset($_GET['verificar'])) {
    try {
        validarMes($mesAlertas);
        $alertas = $gestor->verificarPresupuestos($mesAlertas, $anioAlertas);
    } catch (InvalidArgumentException $e) {
        $errorAlertas = $e->getMessage();
    }
}

$gastosPorCategoria = $gestor->calcularGastoPorCategoria();
$movimientos = $gestor->obtenerMovimientos();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistema de Finanzas Personales</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 20px auto; padding: 0 15px; background: #f4f6f8; color: #222; }
        h1 { text-align: center; }
        section { background: #fff; padding: 15px 20px; margin-bottom: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.15); }
        label { display: block; margin-top: 8px; }
        input, select { padding: 6px; width: 100%; max-width: 300px; box-sizing: border-box; }
        button { margin-top: 12px; padding: 8px 16px; cursor: pointer; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        .ok { background: #d4edda; padding: 10px; border-radius: 6px; }
        .error { background: #f8d7da; padding: 10px; border-radius: 6px; }
        .alerta { background: #fff3cd; padding: 10px; border-radius: 6px; margin-bottom: 8px; }
    </style>
</head>
<body>
    <h1>Sistema de Finanzas Personales</h1>

    <?php if ($flash !== null): ?>
        <p class="<?= e($flash[0]) ?>"><?= e($flash[1]) ?></p>
    <?php endif; ?>

    <section>
        <h2>1. Registrar ingreso o gasto</h2>
        <form method="post">
            <input type="hidden" name="accion" value="movimiento">
            <label>Tipo
                <select name="tipo">
                    <option value="ingreso">Ingreso</option>
                    <option value="gasto">Gasto</option>
                </select>
            </label>
            <label>Categoría <input type="text" name="categoria"></label>
            <label>Descripción <input type="text" name="descripcion"></label>
            <label>Monto <input type="number" name="monto" step="0.01"></label>
            <label>Fecha <input type="date" name="fecha" value="<?= date('Y-m-d') ?>"></label>
            <button type="submit">Registrar</button>
        </form>
    </section>

    <section>
        <h2>2. Definir presupuesto mensual por categoría</h2>
        <form method="post">
            <input type="hidden" name="accion" value="presupuesto">
            <label>Categoría <input type="text" name="categoria"></label>
            <label>Límite <input type="number" name="limite" step="0.01"></label>
            <label>Mes (1-12) <input type="number" name="mes" value="<?= date('n') ?>"></label>
            <label>Año <input type="number" name="anio" value="<?= date('Y') ?>"></label>
            <button type="submit">Definir presupuesto</button>
        </form>
    </section>

    <section>
        <h2>3. Resumen financiero</h2>
        <p>Total ingresos: <strong><?= dinero($gestor->calcularTotalIngresos()) ?></strong></p>
        <p>Total gastos: <strong><?= dinero($gestor->calcularTotalGastos()) ?></strong></p>
        <p>Balance neto: <strong><?= dinero($gestor->calcularBalanceNeto()) ?></strong></p>

        <h3>Gasto por categoría</h3>
        <?php if (empty($gastosPorCategoria)): ?>
            <p>Aún no hay gastos registrados.</p>
        <?php else: ?>
            <table>
                <tr><th>Categoría</th><th>Gastado</th></tr>
                <?php foreach ($gastosPorCategoria as $categoria => $monto): ?>
                    <tr><td><?= e((string) $categoria) ?></td><td><?= dinero($monto) ?></td></tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <h3>Movimientos registrados</h3>
        <?php if (empty($movimientos)): ?>
            <p>Aún no hay movimientos.</p>
        <?php else: ?>
            <table>
                <tr><th>Fecha</th><th>Tipo</th><th>Categoría</th><th>Descripción</th><th>Monto</th></tr>
                <?php foreach ($movimientos as $m): ?>
                    <tr>
                        <td><?= e($m->getFecha()) ?></td>
                        <td><?= e($m->getTipo()->value) ?></td>
                        <td><?= e($m->getCategoria()) ?></td>
                        <td><?= e($m->getDescripcion()) ?></td>
                        <td><?= dinero($m->getMonto()) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </section>

    <section>
        <h2>4. Verificar alertas de presupuesto</h2>
        <form method="get">
            <input type="hidden" name="verificar" value="1">
            <label>Mes (1-12) <input type="number" name="mes" value="<?= $mesAlertas ?>"></label>
            <label>Año <input type="number" name="anio" value="<?= $anioAlertas ?>"></label>
            <button type="submit">Verificar</button>
        </form>

        <?php if ($errorAlertas !== ''): ?>
            <p class="error"><?= e($errorAlertas) ?></p>
        <?php elseif ($alertas !== null): ?>
            <?php if (empty($alertas)): ?>
                <p class="ok">No hay categorías que superen su presupuesto.</p>
            <?php else: ?>
                <?php foreach ($alertas as $alerta): ?>
                    <p class="alerta"><?= e($alerta->generarMensaje()) ?></p>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <section>
        <h2>5. Opciones de datos</h2>
        <form method="post" style="display:inline-block; margin-right:8px;">
            <input type="hidden" name="accion" value="ejemplo">
            <button type="submit">Cargar datos de ejemplo</button>
        </form>
        <form method="post" style="display:inline-block;">
            <input type="hidden" name="accion" value="reiniciar">
            <button type="submit">Borrar todos los datos</button>
        </form>
    </section>
</body>
</html>