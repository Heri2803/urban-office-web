<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RevenueReportExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    /** @var Collection Baris revenue yang sudah difilter (array asosiatif). */
    protected Collection $rows;

    public function __construct(Collection $rows)
    {
        $this->rows = $rows;
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'Transaction ID',
            'Date',
            'Time',
            'Customer',
            'Service',
            'Branch',
            'Mitra',
            'Payment Status',
            'Payment Method',
            'Amount (Rp)',
        ];
    }

    public function map($row): array
    {
        return [
            $row['id'],
            $row['date'],
            $row['time'],
            $row['customer'],
            $row['service'],
            $row['branch'],
            $row['mitra'],
            ucfirst($row['status']),
            $row['paymentMethod'],
            number_format($row['amount'], 0, ',', '.'),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
