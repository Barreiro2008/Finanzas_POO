# 72. Sistema de Finanzas Personales (`Finanzas_POO`)

Gestor de finanzas personales desarrollado en **PHP 8.2** aplicando Programación Orientada a Objetos (POO). Permite registrar movimientos (`Ingreso` y `Gasto`), definir presupuestos mensuales por categoría, calcular acumulados financieros y generar alertas cuando una categoría supera su límite presupuestado.

---

## Estructura del proyecto

```text
Finanzas_POO/
├── Movimiento.php        # Enum TipoMovimiento, clase abstracta Movimiento, Ingreso y Gasto
├── Presupuesto.php       # Clases Presupuesto y AlertaPresupuesto
├── GestorFinanzas.php    # Lógica de negocio, cálculos acumulados y verificación de alertas
├── index.php             # Interfaz web con manejo de sesiones
├── Dockerfile            # Imagen PHP 8.2 + Apache
├── docker-compose.yml    # Servicio web expuesto en el puerto 8080
└── README.md
```

---

## Funcionalidades

* **Registro de movimientos:** Clasificados por tipo (`Ingreso` o `Gasto`), categoría, descripción, monto estrictamente positivo (`> 0`) y fecha (`AAAA-MM-DD`).
* **Presupuestos mensuales:** Definición y actualización de límite (`> 0`) por categoría, mes y año.
* **Cálculos acumulados:** Total de ingresos, total de gastos, balance neto y gasto acumulado por categoría.
* **Alertas de presupuesto:** Verifica qué categorías superaron su límite en un mes/año determinado y genera un mensaje detallando el monto gastado frente al límite definido y su excedente.

---

## Pilares de POO aplicados

* **Abstracción:** `Movimiento` es una clase abstracta que modela la estructura base de cualquier movimiento; `Presupuesto`, `AlertaPresupuesto` y `GestorFinanzas` separan las responsabilidades del dominio.
* **Encapsulamiento:** Atributos `private` y `protected` con validaciones en constructores y setters (rechaza montos/límites $\le 0$, textos vacíos o meses inválidos mediante `InvalidArgumentException`).
* **Herencia:** `Ingreso` y `Gasto` extienden de `Movimiento`, reutilizando atributos, validaciones y getters.
* **Polimorfismo:** `Ingreso` y `Gasto` sobrescriben `getTipo()` y `obtenerImpactoBalance()` (`+$monto` vs `-$monto`), permitiendo que `GestorFinanzas::calcularBalanceNeto()` opere sobre cualquier `Movimiento` de forma uniforme.

---

## Cómo ejecutarlo

### Opción 1: Con Docker (recomendado)

```powershell
docker compose up -d --build
```

Luego abre en tu navegador: `http://localhost:8080`

Para detener el contenedor:

```powershell
docker compose down
```

### Opción 2: Con PHP local (PHP 8.1+)

```powershell
php -S localhost:8080
```

Luego abre en tu navegador: `http://localhost:8080`
