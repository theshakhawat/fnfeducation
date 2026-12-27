<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ConsultationStatus;
use App\Enums\CourseLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateConsultationRequest;
use App\Models\Consultation;
use App\Models\Setting;
use App\Notifications\ConsultationConfirmed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConsultationController extends Controller
{
    /**
     * Column headings of the exported spreadsheet.
     *
     * @var list<string>
     */
    private const EXPORT_COLUMNS = [
        'Reference', 'Full name', 'WhatsApp', 'Email', 'Destination', 'Study level', 'Course', 'University',
        'Last education', 'Result', 'Language test', 'Test score', 'Visit date', 'Visit time', 'Status', 'Admin note', 'Booked at',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'when']);

        $consultations = $this->filteredQuery($filters)
            ->with(['country:id,name', 'course:id,title'])
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Consultations/Index', [
            'consultations' => $consultations,
            'filters' => $filters,
            'statuses' => ConsultationStatus::options(),
            'levels' => CourseLevel::options(),
            'canEmail' => Setting::canSendMail(),
        ]);
    }

    /**
     * Download the bookings matching the current search and filters as a CSV file (opens in Excel).
     */
    public function export(Request $request): StreamedResponse
    {
        $consultations = $this->filteredQuery($request->only(['search', 'status', 'when']))
            ->with(['country:id,name', 'course:id,title,university_id', 'course.university:id,name'])
            ->get();

        $filename = 'consultations-'.now(config('site.consultation.timezone'))->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($consultations): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\u{FEFF}"); // UTF-8 BOM so Excel shows Bangla and other characters correctly.
            fputcsv($output, self::EXPORT_COLUMNS, escape: '');

            foreach ($consultations as $consultation) {
                fputcsv($output, $this->exportRow($consultation), escape: '');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Request $request, Consultation $consultation): Response
    {
        $request->user()->markNotificationsReadFor(route('admin.consultations.show', $consultation, false));
        $consultation->load(['country:id,name', 'course:id,title,university_id', 'course.university:id,name,city']);

        return Inertia::render('Admin/Consultations/Show', [
            'consultation' => $consultation->append('language_test_result'),
            'statuses' => ConsultationStatus::options(),
            'levels' => CourseLevel::options(),
        ]);
    }

    /**
     * Change only the status, e.g. "Confirm" on the dashboard.
     */
    public function updateStatus(Request $request, Consultation $consultation): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::enum(ConsultationStatus::class)]]);

        $consultation->update($validated);

        return back()->with('success', "{$consultation->full_name}'s booking marked as ".strtolower($consultation->status->label()).'.'.$this->emailStudentIfConfirmed($consultation));
    }

    public function update(UpdateConsultationRequest $request, Consultation $consultation): RedirectResponse
    {
        $consultation->update($request->safe()->except('student_message'));

        return back()->with('success', 'Consultation updated successfully.'.$this->emailStudentIfConfirmed($consultation, $request->validated('student_message')));
    }

    /**
     * Emails the student when the booking has just been confirmed, and says
     * what happened so the admin knows whether to follow up on WhatsApp.
     */
    private function emailStudentIfConfirmed(Consultation $consultation, ?string $messageFromOffice = null): string
    {
        if (! $consultation->wasChanged('status') || $consultation->status !== ConsultationStatus::Confirmed) {
            return '';
        }

        if (blank($consultation->email)) {
            return ' This booking has no email address — please let them know on WhatsApp.';
        }

        if (! ConsultationConfirmed::sendFor($consultation, $messageFromOffice)) {
            return ' The confirmation email was not sent because Mail Settings are not set up.';
        }

        return " A confirmation email is on its way to {$consultation->email}.";
    }

    public function destroy(Consultation $consultation): RedirectResponse
    {
        $consultation->delete();

        return redirect()->route('admin.consultations.index')->with('success', 'Consultation deleted successfully.');
    }

    /**
     * Bookings matching the admin's search and filters, in list order.
     *
     * @param  array{search?: string|null, status?: string|null, when?: string|null}  $filters
     * @return Builder<Consultation>
     */
    private function filteredQuery(array $filters): Builder
    {
        $today = now(config('site.consultation.timezone'))->toDateString();

        return Consultation::query()
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($q) => $q
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when(ConsultationStatus::tryFrom($filters['status'] ?? ''), fn ($query, ConsultationStatus $status) => $query->where('status', $status))
            ->when(($filters['when'] ?? null) === 'today', fn ($query) => $query->whereDate('preferred_date', $today)->orderBy('preferred_time'))
            ->when(($filters['when'] ?? null) === 'upcoming', fn ($query) => $query->whereDate('preferred_date', '>=', $today)->orderBy('preferred_date')->orderBy('preferred_time'))
            ->when(($filters['when'] ?? null) === 'past', fn ($query) => $query->whereDate('preferred_date', '<', $today)->orderByDesc('preferred_date'))
            ->latest()
            ->orderByDesc('id');
    }

    /**
     * One CSV row, in the order of EXPORT_COLUMNS.
     *
     * @return list<string>
     */
    private function exportRow(Consultation $consultation): array
    {
        return [
            $consultation->reference(),
            $this->csvText($consultation->full_name),
            $this->csvPhone($consultation->phone),
            $this->csvText($consultation->email),
            $this->csvText($consultation->country?->name),
            $consultation->study_level?->label() ?? '',
            $this->csvText($consultation->course?->title),
            $this->csvText($consultation->course?->university?->name),
            $this->csvText($consultation->last_education),
            $this->csvText($consultation->result),
            $this->csvText($consultation->language_test?->displayName($consultation->language_test_name) ?? 'Not taken'),
            $this->csvText($consultation->language_test_score),
            $consultation->preferred_date->format('Y-m-d'),
            date('g:i A', strtotime($consultation->preferred_time)),
            $consultation->status->label(),
            $this->csvText($consultation->admin_note),
            $consultation->created_at->timezone(config('site.consultation.timezone'))->format('Y-m-d g:i A'),
        ];
    }

    /**
     * Free text from the website, made safe for spreadsheets: a value starting with
     * a formula character is prefixed with an apostrophe so it is never run.
     */
    private function csvText(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    /**
     * Phone numbers as Excel text, so "+8801…" keeps its plus sign and digits.
     * Only digits, spaces, dashes and a leading plus are allowed through.
     */
    private function csvPhone(?string $phone): string
    {
        $phone = (string) $phone;

        return preg_match('/^\+?[0-9][0-9\s-]*$/', $phone) ? '="'.$phone.'"' : $this->csvText($phone);
    }
}
