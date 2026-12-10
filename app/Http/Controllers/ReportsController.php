<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Reports\Report;
use App\Reports\ReportDocuments\DemoReport;
use App\Reports\ReportDocuments\MyRoomsReport;
use App\Services\LoggerService;
use App\Services\ReportGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use InvalidArgumentException;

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
        if ($user->hasRole('admin')) {
            return true;
        }

        $roles = $report['roles'] ?? [];
        $permission = $report['permission'] ?? null;

        // No restrictions defined = open to any logged-in user
        if (empty($roles) && ! $permission) {
            return true;
        }

        return (! empty($roles) && $user->hasAnyRole($roles))
            || ($permission && $user->can($permission));
    }

    /**
     * @param  array{formats?: list<string>}  $report
     */
    private function supportsFormat(array $report, string $format): bool
    {
        return \in_array($format, $report['formats'] ?? ['pdf'], true);
    }

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $reports = collect($this->reports())
            ->filter(fn (array $report) => $this->canView($user, $report));

        $supports = fn (string $format) => fn (array $report) => $this->supportsFormat($report, $format);

        return view('reports.reports', [
            'reports' => $reports->all(),
            'reportsThatCanBePdf' => $reports->filter($supports('pdf'))->all(),
            'reportsThatCanBeCSV' => $reports->filter($supports('csv'))->all(),
        ]);
    }

    public function generatePdf(Request $request, ReportGenerator $reports, string $report): Response|RedirectResponse
    {
        return $this->generate($request, $reports, $report, 'pdf');
    }

    public function generateCsv(Request $request, ReportGenerator $reports, string $report): Response|RedirectResponse
    {
        // Optional ?table=Heading picks which table to export when a report has several.
        $options = array_filter(['table' => $request->query('table')], is_string(...));

        return $this->generate($request, $reports, $report, 'csv', $options);
    }

    /**
     * @param  array<string, mixed>  $options  Passed to the format's renderer
     */
    private function generate(
        Request $request,
        ReportGenerator $reports,
        string $report,
        string $format,
        array $options = [],
    ): Response|RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        $definition = $this->reports()[$report] ?? abort(404);

        if (! $this->canView($user, $definition)) {
            LoggerService::reportGenerateFail($user, $report);

            abort(403);
        }

        if (! $this->supportsFormat($definition, $format)) {
            abort(404);
        }

        LoggerService::reportGenerate($user, $report);

        $generator = self::GENERATORS[$report] ?? null;

        if ($generator === null) {
            return back()->withErrors(['report' => 'Report not implemented yet.']);
        }

        try {
            return $reports->response(app($generator)->build($user), $format, $options);
        } catch (InvalidArgumentException $e) {
            // e.g. the report has no table to export as CSV, or an unknown ?table= name
            return back()->withErrors(['report' => $e->getMessage()]);
        }
    }
}
