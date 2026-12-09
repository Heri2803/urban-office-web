<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BookingReportExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    /** @var Collection Baris booking yang sudah difilter (array asosiatif). */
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
            'Booking ID',
            'Customer',
            'Email',
            'Mitra',
            'Branch',
            'Service',
            'Date',
            'Amount (Rp)',
            'Discount (Rp)',
            'Payment Status',
            'Payment Method',
        ];
    }

    public function map($row): array
    {
        return [
            $row['id'],
            $row['customerName'],
            $row['customerEmail'],
            $row['mitraName'],
            $row['branchName'],
            $row['serviceType'],
            $row['date'],
            number_format($row['revenue'], 0, ',', '.'),
            number_format($row['discount'], 0, ',', '.'),
            ucfirst($row['paymentStatus']),
            $row['paymentMethod'],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
