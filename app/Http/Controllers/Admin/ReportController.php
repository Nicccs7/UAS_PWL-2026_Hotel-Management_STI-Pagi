<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\ServiceOrder;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $reportData = $this->buildReportData($request);

        return view('admin.reports.index', $reportData);
    }

    public function exportPdf(Request $request): Response
    {
        $reportData = $this->buildReportData($request);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('pdf.report', $reportData)->render());
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'laporan-hotel-'.$reportData['startDate'].'-sd-'.$reportData['endDate'].'.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $reportData = $this->buildReportData($request);
        $type = $reportData['type'];
        $filename = "laporan-{$type}-{$reportData['startDate']}-sd-{$reportData['endDate']}.xlsx";
        $tempPath = storage_path('app/'.uniqid('report_', true).'.xlsx');

        $writer = new Writer();
        $writer->openToFile($tempPath);

        if ($type === 'room_service') {
            $writer->addRow(Row::fromValues([
                'Tanggal',
                'Kode Booking',
                'Kamar',
                'Tamu',
                'Layanan',
                'Kategori',
                'Qty',
                'Harga Satuan',
                'Subtotal',
                'Status',
            ]));

            foreach ($reportData['serviceOrders'] as $order) {
                $writer->addRow(Row::fromValues([
                    $order->created_at?->format('Y-m-d H:i') ?? '-',
                    $order->reservation?->booking_code ?? '-',
                    $order->reservation?->room?->room_number ?? '-',
                    $order->reservation?->customer_name ?? '-',
                    $order->service?->name ?? '-',
                    $order->service?->category ?? '-',
                    (int) $order->quantity,
                    (float) $order->unit_price,
                    (float) $order->subtotal,
                    $order->status,
                ]));
            }
        } else {
            $writer->addRow(Row::fromValues([
                'Kode Booking',
                'Tamu',
                'Tipe Kamar',
                'No Kamar',
                'Check-In',
                'Check-Out',
                'Malam',
                'Subtotal Kamar',
                'Subtotal Layanan',
                'Diskon',
                'Grand Total',
                'Status Reservasi',
                'Status Bayar',
            ]));

            foreach ($reportData['reservations'] as $reservation) {
                $writer->addRow(Row::fromValues([
                    $reservation->booking_code,
                    $reservation->customer_name,
                    $reservation->roomType?->name ?? '-',
                    $reservation->room?->room_number ?? '-',
                    $reservation->check_in_date->format('Y-m-d'),
                    $reservation->check_out_date->format('Y-m-d'),
                    (int) $reservation->total_nights,
                    (float) $reservation->room_subtotal,
                    (float) $reservation->service_subtotal,
                    (float) $reservation->discount_amount,
                    (float) $reservation->grand_total,
                    $reservation->status,
                    $reservation->payment_status,
                ]));
            }
        }

        $writer->close();

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportData(Request $request): array
    {
        $startDate = $request->filled('start_date')
            ? Carbon::parse((string) $request->input('start_date'))->startOfDay()
            : Carbon::now()->startOfMonth();
        $endDate = $request->filled('end_date')
            ? Carbon::parse((string) $request->input('end_date'))->endOfDay()
            : Carbon::now()->endOfMonth();

        if ($endDate->lt($startDate)) {
            $endDate = $startDate->copy()->endOfDay();
        }

        $type = in_array((string) $request->input('type'), ['revenue', 'occupancy', 'room_service'], true)
            ? (string) $request->input('type')
            : 'revenue';

        $reservations = Reservation::query()
            ->with(['roomType', 'room', 'payments'])
            ->whereBetween('check_in_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->where('status', '!=', Reservation::STATUS_CANCELLED)
            ->orderBy('check_in_date')
            ->get();

        $payments = Payment::query()
            ->with('reservation')
            ->where('status', Payment::STATUS_VERIFIED)
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->orderBy('paid_at')
            ->get();

        $serviceOrders = ServiceOrder::query()
            ->with(['reservation.room', 'service'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', '!=', ServiceOrder::STATUS_CANCELLED)
            ->orderBy('created_at')
            ->get();

        $totalOperationalRooms = Room::query()
            ->where('status', '!=', Room::STATUS_MAINTENANCE)
            ->count();
        $periodDays = max(1, (int) $startDate->diffInDays($endDate) + 1);
        $soldRoomNights = (int) $reservations->sum('total_nights');
        $availableRoomNights = $totalOperationalRooms * $periodDays;
        $occupancyRate = $availableRoomNights > 0
            ? min(100.0, round(($soldRoomNights / $availableRoomNights) * 100, 1))
            : 0.0;

        return [
            'type' => $type,
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
            'reservations' => $reservations,
            'payments' => $payments,
            'serviceOrders' => $serviceOrders,
            'summary' => [
                'total_revenue' => (float) $payments->sum('amount'),
                'total_reservations' => $reservations->count(),
                'sold_room_nights' => $soldRoomNights,
                'occupancy_rate' => $occupancyRate,
                'room_service_revenue' => (float) $serviceOrders->where('status', ServiceOrder::STATUS_COMPLETED)->sum('subtotal'),
            ],
        ];
    }
}
