<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardOverview;
use App\Services\PerformanceReportExporter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DashboardExportController extends Controller
{
    public function __invoke(Request $request, string $format, DashboardOverview $overview, PerformanceReportExporter $exporter): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $role = $user->roleName();
        abort_if($role === null, 403);
        abort_unless(in_array($format, ['pdf', 'docx', 'xlsx'], true), 404);

        $now = CarbonImmutable::now('Asia/Jakarta')->locale(app()->getLocale());
        $periodStart = $now->subDays(89);
        $report = $overview->build($user, $role);
        $context = [
            'userName' => $user->name,
            'roleLabel' => __($role->label()),
            'generatedAt' => $now->translatedFormat('d F Y, H:i').' WIB',
            'period' => $periodStart->translatedFormat('d M Y').' - '.$now->translatedFormat('d M Y').' WIB',
            'filename' => 'tourism360-'.$role->value.'-'.$now->format('Ymd'),
            'isDemo' => $user->is_demo,
        ];

        return $exporter->export($format, $report, $context);
    }
}
