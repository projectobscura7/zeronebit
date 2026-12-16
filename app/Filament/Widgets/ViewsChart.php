<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class ViewsChart extends ChartWidget
{
    protected static ?string $heading = 'Page Views (Last 30 Days)';
    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $data = DB::table('page_views')
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $labels = [];
        $values = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $labels[] = now()->subDays($i)->format('M d');
            $values[] = $data->firstWhere('date', $date)?->count ?? 0;
        }

        return [
            'datasets' => [[
                'label' => 'Page Views',
                'data' => $values,
                'fill' => true,
                'borderColor' => '#667eea',
                'backgroundColor' => 'rgba(102,126,234,0.1)',
                'tension' => 0.3,
            ]],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
