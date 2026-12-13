<?php

namespace App\Http\Controllers\Coordinator;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Category;
use App\Models\CategoryAwardDecision;
use App\Models\StudentAward;
use App\Models\StudentProfile;
use App\Services\CategoryAwardRanking;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CategoryAwardController extends Controller
{
    public function index(Request $request, CategoryAwardRanking $ranking)
    {
        $categories = Category::selectable()->orderBy('name')->get();
        $selection = [];
        $decision = null;
        $preview = null;

        if ($request->hasAny(['category_id', 'start_date', 'end_date'])) {
            $validator = Validator::make($request->query(), $this->sessionRules());
            if ($validator->fails()) {
                return redirect()->route('coordinator.awards.categories.index')->withErrors($validator)->withInput();
            }

            $selection = $validator->validated();
            $decision = CategoryAwardDecision::forSession($selection['category_id'], $selection['start_date'], $selection['end_date'])->first();

            if ($decision === null) {
                $leaders = $ranking->leaders($selection['category_id'], $selection['start_date'], $selection['end_date']);
                $winners = $ranking->winners($leaders);
                $preview = [
                    'leaders' => $leaders,
                    'winner_ids' => array_column($winners, 'student_id'),
                    'tie_breaker' => $ranking->tieBreaker($leaders, count($winners)),
                    'undated_count' => $ranking->undatedCount($selection['category_id']),
                    'students' => StudentProfile::with('user')->whereKey(array_column($leaders, 'student_id'))
                        ->get()->keyBy('id'),
                    'token' => $this->previewToken($selection, $leaders),
                ];
            } else {
                $decision->load('awards.student.user');
            }
        }

        return view('coordinator.awards.categories', compact('categories', 'selection', 'decision', 'preview'));
    }

    public function store(Request $request, CategoryAwardRanking $ranking, NotificationService $notifications)
    {
        $selection = $request->validate($this->sessionRules());
        $token = $request->validate(['preview_token' => ['required', 'string', 'size:64']])['preview_token'];
        $coordinatorId = $request->user()->id;
        $reviewUrl = route('coordinator.awards.categories.index', $selection);

        $published = DB::transaction(function () use ($selection, $token, $coordinatorId, $ranking, $notifications, $reviewUrl) {
            $category = Category::selectable()->lockForUpdate()->findOrFail($selection['category_id']);
            $startDate = $selection['start_date'];
            $endDate = $selection['end_date'];

            if (CategoryAwardDecision::forSession($category->id, $startDate, $endDate)->exists()) {
                return false;
            }

            $leaders = $ranking->leaders($category->id, $startDate, $endDate);
            if ($leaders === [] || ! hash_equals($this->previewToken($selection, $leaders), $token)) {
                throw ValidationException::withMessages([
                    'preview_token' => __('The results changed. Review the latest preview before confirming.'),
                ])->redirectTo($reviewUrl);
            }

            $winners = $ranking->winners($leaders);
            $students = StudentProfile::activeStudent()->whereKey(array_column($winners, 'student_id'))
                ->lockForUpdate()->get();

            if ($students->count() !== count($winners)) {
                throw ValidationException::withMessages([
                    'preview_token' => __('The results changed. Review the latest preview before confirming.'),
                ])->redirectTo($reviewUrl);
            }

            $decision = CategoryAwardDecision::create([
                ...$selection,
                'official_code' => $category->official_code,
                'points' => $winners[0]['points'],
                'medals' => $winners[0]['medals'],
                'recipient_count' => $students->count(),
                'confirmed_by' => $coordinatorId,
            ]);

            foreach ($students as $student) {
                $decision->awards()->create([
                    'student_id' => $student->id,
                    'award_name' => StudentAward::CATEGORY_TITLE,
                    'award_category' => $category->name,
                    'award_date' => today(Activity::TIMEZONE)->toDateString(),
                    'recommended_by' => $coordinatorId,
                ]);
                $notifications->send(
                    $student->user_id,
                    StudentAward::CATEGORY_NOTIFICATION,
                    'student_award',
                    route('student.awards.index')
                );
            }

            return true;
        }, 3);

        return redirect()->to($reviewUrl)->with('success', $published
            ? __('Category awards confirmed.')
            : __('Awards for this category and session have already been confirmed.'));
    }

    private function sessionRules(): array
    {
        return [
            'category_id' => ['required', 'integer', Category::selectionRule()],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date', 'before_or_equal:'.today(Activity::TIMEZONE)->toDateString()],
        ];
    }

    private function previewToken(array $selection, array $leaders): string
    {
        $selection['category_id'] = (int) $selection['category_id'];
        ksort($selection);

        return hash_hmac('sha256', json_encode([$selection, $leaders], JSON_THROW_ON_ERROR), config('app.key'));
    }
}
