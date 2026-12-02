<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Retirada;
use App\Models\Venda;
use RuntimeException;

/** Regras de comissão e retirada da revendedora. */
final class FinanceiroService
{
    public static function validarMes(string $mes): bool
    {
        return (bool)preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes);
    }

    /** @return array{0:string,1:string} início do mês e início do mês seguinte (Y-m-d) */
    public static function intervaloDoMes(string $mes): array
    {
        $inicio = $mes . '-01';
        return [$inicio, date('Y-m-d', strtotime($inicio . ' +1 month'))];
    }

    /** Comissão do mês (soma de todas as marcas), retiradas e quanto ainda pode ser retirado. */
    public static function resumoDoMes(string $monthStart, string $nextMonthStart): array
    {
        $comissao      = Venda::lucroPeriodo($monthStart, $nextMonthStart);
        $retiradas     = Retirada::doPeriodo($monthStart, $nextMonthStart);
        $totalRetirado = array_sum(array_map(fn($r) => (float)$r['valor'], $retiradas));

        return [
            'comissao'      => $comissao,
            'retiradas'     => $retiradas,
            'totalRetirado' => $totalRetirado,
            'disponivel'    => max(0.0, $comissao - $totalRetirado),
        ];
    }

    public static function registrarRetirada(int $usuarioId, string $mes, string $data, mixed $valor, string $obs): void
    {
        $valor = filter_var($valor, FILTER_VALIDATE_FLOAT);
        if (
            !self::validarMes($mes) ||
            !$data || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) ||
            substr($data, 0, 7) !== $mes ||
            $valor === false || $valor <= 0
        ) {
            throw new RuntimeException('Informe uma data válida dentro do mês selecionado e um valor maior que zero.');
        }

        [$inicio, $proximo] = self::intervaloDoMes($mes);
        $disponivel = self::resumoDoMes($inicio, $proximo)['disponivel'];
        if ((float)$valor > $disponivel + 0.0001) {
            throw new RuntimeException('O valor informado ultrapassa a comissão disponível do mês. Disponível: ' . money($disponivel));
        }
        Retirada::create($usuarioId, $data, (float)$valor, $obs !== '' ? $obs : null);
    }
}
