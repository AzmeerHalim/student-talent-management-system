<?php

namespace App\Http\Requests;

use App\Models\Achievement;
use App\Models\StudentProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FacultyReportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'programme' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('date_from'), 'after_or_equal:date_from')],
        ];
    }

    public function filters(): array
    {
        $filters = array_filter($this->validated(), fn ($value) => filled($value));

        if (isset($filters['programme'])) {
            $filters['programme'] = StudentProfile::PROGRAMMES[$filters['programme']] ?? $filters['programme'];
        }

        return $filters;
    }

    public function achievements(): Builder
    {
        $query = Achievement::query();

        if ($programme = $this->filters()['programme'] ?? null) {
            $query->whereHas('student', fn (Builder $student) => $this->filterProgramme($student, $programme));
        }

        return $this->filterDates($query);
    }

    public function students(): Builder
    {
        $query = StudentProfile::query();

        if ($programme = $this->filters()['programme'] ?? null) {
            $this->filterProgramme($query, $programme);
        }

        return $this->filterDates($query);
    }

    private function filterProgramme(Builder $query, string $programme): Builder
    {
        $code = array_search($programme, StudentProfile::PROGRAMMES, true);

        return $query->whereIn('programme', $code === false ? [$programme] : [$programme, $code]);
    }

    private function filterDates(Builder $query): Builder
    {
        $filters = $this->filters();
        $createdAt = $query->getModel()->qualifyColumn('created_at');

        return $query
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate($createdAt, '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate($createdAt, '<=', $date));
    }
}
