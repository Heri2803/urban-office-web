<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class OccupancyReportExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    /** @var Collection Baris okupansi per-room (array asosiatif). */
    protected Collection $rooms;

    public function __construct(Collection $rooms)
    {
        $this->rooms = $rooms;
    }

    public function collection(): Collection
    {
        return $this->rooms;
    }

    public function headings(): array
    {
        return [
            'Room',
            'Service',
            'Branch',
            'Available Hours',
            'Booked Hours',
            'Unutilized Hours',
            'Occupancy (%)',
            'Revenue (Rp)',
        ];
    }

    public function map($room): array
    {
        return [
            $room['number'],
            $room['service'],
            $room['branch'],
            $room['availableHours'],
            $room['bookedHours'],
            $room['unutilizedHours'],
            $room['occupancy'],
            number_format($room['revenue'], 0, ',', '.'),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
