<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LoggerService;
use Com\Tecnick\Pdf\Tcpdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

use function strlen;

class ReportsController extends Controller
{
    /**
     * @return array<string, array{
     *     name: string,
     *     description: string,
     *     roles?: list<string>,
     *     permission?: string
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
     *     permission?: string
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

        return view('reports.reports', compact('reports'));
    }

    public function generate(Request $request, string $report): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $definition = $this->reports()[$report] ?? abort(404);

        if (! $this->canView($user, $definition)) {
            LoggerService::reportGenerateFail($user, $report);

            abort(403);
        }

        LoggerService::reportGenerate($user, $report);

        return match ($report) {
            'demo' => $this->generateDemoReport($user),
            default => back()->withErrors(['report' => 'Report not implemented yet.'])
        };
    }

    private function newPdf(string $title, string $filename): Tcpdf
    {
        $pdf = new Tcpdf;

        $pdf->setCreator(config('app.name'));
        $pdf->setAuthor(config('app.name'));
        $pdf->setTitle($title);
        $pdf->setPDFFilename($filename);
        $pdf->enableDefaultPageContent(false);

        return $pdf;
    }

    private function pdfResponse(Tcpdf $pdf, string $filename): Response
    {
        $raw = $pdf->getOutPDFString();

        return response($raw, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"$filename\"",
            'Content-Length' => strlen($raw),
        ]);
    }

    private function generateDemoReport(User $user): Response
    {
        $filename = 'demo-report-'.now()->format('Y-m-d-His').'.pdf';
        $pdf = $this->newPdf('Demo Report', $filename);

        $roles = $user->getRoleNames()->sort()->values();
        $direct = $user->getDirectPermissions()->pluck('name');
        $viaRoles = $user->getPermissionsViaRoles()->pluck('name');
        $allPermissions = $user->getAllPermissions()->pluck('name')->sort()->values();

        $list = function ($items): string {
            if ($items->isEmpty()) {
                return '<i style="color:#6b7280;">None</i>';
            }

            return $items
                ->map(fn ($item) => '&bull; '.e($item))
                ->implode('<br />');
        };

        $permissionRows = '';
        foreach ($allPermissions as $i => $name) {
            $bg = $i % 2 === 0 ? '#ffffff' : '#f3f4f6';
            $source = match (true) {
                $direct->contains($name) && $viaRoles->contains($name) => 'Direct + role',
                $direct->contains($name) => 'Direct',
                default => 'Via role',
            };

            $permissionRows .= '<tr style="background-color:'.$bg.';">'
                .'<td>'.e($name).'</td>'
                .'<td>'.$source.'</td>'
                .'</tr>';
        }

        if ($permissionRows === '') {
            $permissionRows = '<tr><td colspan="2"><i>No permissions assigned.</i></td></tr>';
        }

        $html = '
            <h1 style="font-size:20pt; color:#1f2937;">Demo Report</h1>
            <p style="font-size:9pt; color:#6b7280;">Generated '.e(now()->format('d M Y H:i')).'</p>
            <br />

            <h2 style="font-size:13pt; color:#1f2937;">User</h2>
            <table cellpadding="4" cellspacing="0" style="font-size:10pt;">
                <tr>
                    <td width="20%"><b>Name</b></td>
                    <td width="80%">'.e($user->name).'</td>
                </tr>
                <tr>
                    <td><b>Email</b></td>
                    <td>'.e($user->email).'</td>
                </tr>
            </table>
            <br />

            <h2 style="font-size:13pt; color:#1f2937;">Roles</h2>
            <p style="font-size:10pt;">'.$list($roles).'</p>
            <br />

            <h2 style="font-size:13pt; color:#1f2937;">Permissions ('.$allPermissions->count().')</h2>
            <table cellpadding="4" cellspacing="0" style="font-size:9pt;">
                <thead>
                    <tr style="background-color:#1f2937; color:#ffffff;">
                        <th width="65%"><b>Permission</b></th>
                        <th width="35%"><b>Granted</b></th>
                    </tr>
                </thead>
                <tbody>'.$permissionRows.'</tbody>
            </table>';

        $font = $pdf->font->insert($pdf->pon, 'helvetica', '', 10);
        $pdf->addPage();
        $pdf->page->addContent($font['out']);
        $pdf->addHTMLCell($html, 15, 15, 180);

        return $this->pdfResponse($pdf, $filename);
    }
}
