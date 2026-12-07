<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Reports\Report;
use App\Reports\ReportDocuments\DemoReport;
use App\Reports\ReportDocuments\MyRoomsReport;
use App\Services\LoggerService;
use App\Services\PdfReportRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportsController extends Controller
{
    /**
     * Maps a report key (from config/reports.php) to the class that builds it.
     * To add a report: add its config entry, create a Report class, register it here.
     *
     * @var array<string, class-string<Report>>
     */
    private const array GENERATORS = [
        'demo' => DemoReport::class,
        'my rooms' => MyRoomsReport::class,
    ];

    /**
     * @return array<string, array{
     *     name: string,
     *     description: string,
     *     roles?: list<string>,
     *     permission?: string,
     *     formats?: list<string>
     * }>
     */
    private function reports(): array
    {
        return config('reports');
    }

    /**
     * @param  array{
     *     name: string,
     *     description: string,
     *     roles?: list<string>,
     *     permission?: string,
     *     formats?: list<string>
     * }  $report
     */
    private function canView(User $user, array $report): bool
    {
        $roles = $report['roles'] ?? [];
        $permission = $report['permission'] ?? null;

        // No restrictions defined = open to any logged-in user
        if (empty($roles) && ! $permission) {
            return true;
        }

        return (! empty($roles) && $user->hasAnyRole($roles))
            || ($permission && $user->can($permission));
    }

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $reports = collect($this->reports())
            ->filter(fn ($report) => $this->canView($user, $report))
            ->all();

        $reportsThatCanBeCSV = collect($reports)
            ->filter(fn ($report) => \in_array('csv', $report['formats'] ?? ['pdf'], true))
            ->all();

        return view('reports.reports', compact('reports', 'reportsThatCanBeCSV'));
    }

    public function generatePdf(Request $request, PdfReportRenderer $renderer, string $report): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $definition = $this->reports()[$report] ?? abort(404);

        if (! $this->canView($user, $definition)) {
            LoggerService::reportGenerateFail($user, $report);

            abort(403);
        }

        LoggerService::reportGenerate($user, $report);

        $generator = self::GENERATORS[$report] ?? null;

        if ($generator === null) {
            return back()->withErrors(['report' => 'Report not implemented yet.']);
        }

        return $renderer->response(app($generator)->build($user));
    }

    public function generateCsv(Request $request, string $report): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $definition = $this->reports()[$report] ?? abort(404);

        if (! $this->canView($user, $definition)) {
            LoggerService::reportGenerateFail($user, $report);

            abort(403);
        }

        LoggerService::reportGenerate($user, $report);

        $generator = self::GENERATORS[$report] ?? null;

        if ($generator === null) {
            return back()->withErrors(['report' => 'Report not implemented yet.']);
        }

        return back()->withErrors(['report' => 'CSV generation not implemented yet.']);
    }
}
