<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBlockRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isElectionManager() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $track = $this->input('track') ?: null;
        $sectionIdentity = Rule::unique('blocks', 'section')->where(function ($query) use ($track): void {
            $query->where('program', 'BSIT')
                ->where('year_level', $this->input('year_level'))
                ->where('semester', $this->input('semester'));

            if ($track) {
                $query->where('track', $track);
            } else {
                $query->whereNull('track');
            }
        });

        $block = $this->route('block');
        if ($block instanceof \App\Models\Block) {
            $sectionIdentity->ignore($block->id);
        }

        return [
            'program' => ['required', Rule::in(['BSIT'])],
            'section' => ['required', 'regex:/^[1-4][1-3]0[1-5]$/', $sectionIdentity],
            'block_number' => ['required', 'integer', 'between:1,5'],
            'year_level' => ['required', 'integer', 'between:1,4'],
            'semester' => [
                'required', 'integer', 'between:1,3',
                function ($attribute, $value, $fail): void {
                    $year = (int) $this->input('year_level');
                    $semestersByYear = [1 => [1, 2], 2 => [1, 2], 3 => [1, 2, 3], 4 => [1, 2]];

                    if (! in_array((int) $value, $semestersByYear[$year] ?? [], true)) {
                        $fail('This year level does not use the selected semester.');
                    }
                },
            ],
            'track' => [
                Rule::requiredIf(fn () => (int) $this->input('year_level') >= 3),
                'nullable', Rule::in(['BA', 'NT']),
                function ($attribute, $value, $fail): void {
                    $year = (int) $this->input('year_level');
                    $semester = (int) $this->input('semester');

                    if ($year >= 3 && ! $value) {
                        $fail('Select a major for Year 3 and Year 4 blocks.');
                    } elseif ($year <= 2 && $value) {
                        $fail('Year 1 and Year 2 blocks do not use a major.');
                    } elseif ($year === 4 && $semester === 2 && $value !== 'BA') {
                        $fail('Year 4, Semester 2 is available for BA blocks only.');
                    }
                },
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $year = (int) $this->input('year_level');
        $semester = (int) $this->input('semester');
        $number = (int) $this->input('block_number');

        $this->merge([
            'program' => 'BSIT',
            'section' => sprintf('%d%d%02d', $year, $semester, $number),
        ]);
    }
}
