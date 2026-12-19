<?php

namespace App\Services;

use App\Http\Requests\NumberFilterRequest;
use App\Models\Number;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export numbers as CSV using the filename template from settings.
 */
class NumberExport
{
    private NumberFilterRequest $request;

    public function __construct(NumberFilterRequest $request)
    {
        $this->request = $request;
    }

    public function download(): StreamedResponse
    {
        $filename = $this->generateFilename();
        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->stream(
            fn () => $this->stream(),
            200,
            $headers
        );
    }

    private function stream(): void
    {
        $output = fopen('php://output', 'w');
        fputcsv($output, ['MSISDN', 'Range', 'Status', 'Agent', 'Client', 'Payout', 'Assigned At']);

        $query = Number::with('agent', 'client');

        if ($this->request->has('range_id') && $this->request->range_id) {
            $query->where('range_id', $this->request->range_id);
        }

        if ($this->request->has('status') && $this->request->status) {
            $query->where('status', $this->request->status);
        }

        if ($this->request->has('search') && $this->request->search) {
            $query->where('msisdn', 'ilike', '%' . $this->request->search . '%');
        }

        $query->cursor()->each(function ($number) use ($output) {
            fputcsv($output, [
                $number->msisdn,
                $number->range->name ?? '',
                $number->status,
                $number->agent?->username ?? '',
                $number->client?->username ?? '',
                $number->agent_payout,
                $number->allocated_at?->format('Y-m-d H:i:s') ?? '',
            ]);
        });

        fclose($output);
    }

    private function generateFilename(): string
    {
        $template = Setting::get('tpl_allocated', '{range}_{date}.csv');
        $count = DB::table('numbers')->count();

        return FilenameTemplate::render($template, [
            'user' => $this->request->user()->username,
            'role' => $this->request->user()->role,
            'range' => 'numbers',
            'count' => $count,
        ]);
    }
}
