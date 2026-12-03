<?php

class Presupuesto
{
    private string $categoria;
    private float $limite;
    private int $mes;
    private int $anio;

    public function __construct(
        string $categoria, 
        float $limite, 
        int $mes, 
        int $anio)
    {
        if ($categoria === '') {
            throw new InvalidArgumentException('La categoría no puede estar vacía.');
        }
        if ($limite <= 0) {
            throw new InvalidArgumentException('El límite debe ser mayor a cero.');
        }
        if ($mes < 1 || $mes > 12) {
            throw new InvalidArgumentException('El mes debe estar entre 1 y 12.');
        }

        $this->categoria = $categoria;
        $this->limite = $limite;
        $this->mes = $mes;
        $this->anio = $anio;
    }

    public function getCategoria(): string
    {
        return $this->categoria;
    }

    public function getLimite(): float
    {
        return $this->limite;
    }

    public function getMes(): int
    {
        return $this->mes;
    }

    public function getAnio(): int
    {
        return $this->anio;
    }

    public function setLimite(float $nuevoLimite): void
    {
        if ($nuevoLimite <= 0) {
            throw new InvalidArgumentException('El límite debe ser mayor a cero.');
        }
        $this->limite = $nuevoLimite;
    }
}

class AlertaPresupuesto
{
    private string $categoria;
    private float $montoGastado;
    private float $limiteDefinido;

    public function __construct(
        string $categoria, 
        float $montoGastado, 
        float $limiteDefinido)
    {
        $this->categoria = $categoria;
        $this->montoGastado = $montoGastado;
        $this->limiteDefinido = $limiteDefinido;
    }

    public function getCategoria(): string
    {
        return $this->categoria;
    }

    public function getMontoGastado(): float
    {
        return $this->montoGastado;
    }

    public function getLimiteDefinido(): float
    {
        return $this->limiteDefinido;
    }

    public function getExcedente(): float
    {
        return $this->montoGastado - $this->limiteDefinido;
    }

    public function generarMensaje(): string
    {
        return "ALERTA: La categoría '" . $this->categoria . "' superó su presupuesto. "
            . "Gastado: $" . $this->montoGastado
            . " | Límite: $" . $this->limiteDefinido
            . " | Excedente: $" . $this->getExcedente();
    }
}