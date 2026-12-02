<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BoletoMarca;
use App\Models\Venda;

/** Indicadores do painel para um mês de referência. */
final class DashboardService
{
    private const MESES = [
        1 => 'janeiro',
        2 => 'fevereiro',
        3 => 'março',
        4 => 'abril',
        5 => 'maio',
        6 => 'junho',
        7 => 'julho',
        8 => 'agosto',
        9 => 'setembro',
        10 => 'outubro',
        11 => 'novembro',
        12 => 'dezembro'
    ];

    public static function dados(string $mesInformado): array
    {
        $selectedMonth = FinanceiroService::validarMes($mesInformado) ? $mesInformado : date('Y-m');
        [$monthStart, $nextMonthStart] = FinanceiroService::intervaloDoMes($selectedMonth);

        $vendas = Venda::resumoPeriodo($monthStart, $nextMonthStart);
        $fin    = FinanceiroService::resumoDoMes($monthStart, $nextMonthStart);

        // 1) total vendido  2) comissão de todas as marcas  3) retirado da comissão
        $totalVendas   = (float)$vendas['faturamento'];
        $totalComissao = (float)$fin['comissao'];
        $totalRetirado = (float)$fin['totalRetirado'];

        // 4) saldo sem a comissão: o que das vendas pertence às marcas
        $saldoSemComissao = $totalVendas - $totalComissao;

        // 7) boletos pagos no mês  8) o que sobrou do saldo após pagar os boletos
        $boletosPagos = BoletoMarca::totalPagoNoPeriodo($monthStart, $nextMonthStart);
        $sobra        = $saldoSemComissao - $boletosPagos;

        // 5) por marca
        $brandSales = Venda::porMarca($monthStart, $nextMonthStart);

        return [
            'selectedMonth' => $selectedMonth,
            'monthStart' => $monthStart,
            'nextMonthStart' => $nextMonthStart,
            'monthLabel' => self::MESES[(int)date('n', strtotime($monthStart))] . ' de ' . date('Y', strtotime($monthStart)),
            'salesCount' => (int)$vendas['quantidade'],
            'totalSales' => $totalVendas,
            'totalCommission' => $totalComissao,
            'totalWithdrawn' => $totalRetirado,
            'withdrawalAvailable' => $fin['disponivel'],
            'withdrawalRows' => $fin['retiradas'],
            'balanceNoCommission' => $saldoSemComissao,
            'billsPaid' => $boletosPagos,
            'billsPaidRows' => BoletoMarca::pagosNoPeriodo($monthStart, $nextMonthStart),
            'leftover' => $sobra,
            'brandSales' => $brandSales,
            'brandUnitsTotal' => array_sum(array_map(fn($b) => (int)$b['unidades'], $brandSales)),
            'brandOrdersTotal' => $vendas['quantidade'],
            'brandChartMax' => max(array_merge([1.0], array_map(fn($b) => (float)$b['faturamento'], $brandSales))),
            'soldItems' => Venda::itensDoPeriodo($monthStart, $nextMonthStart),
        ];
    }
}
