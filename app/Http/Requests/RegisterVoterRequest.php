<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterVoterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        $studentId = $this->input('student_id');

        if (is_string($email)) {
            $this->merge(['email' => mb_strtolower(trim($email))]);
        }

        if (is_string($studentId) && preg_match('/^\d{7}$/', trim($studentId)) === 1) {
            $digits = trim($studentId);
            $this->merge(['student_id' => substr($digits, 0, 2).'-'.substr($digits, 2)]);
        }
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $yearLevel = (int) $this->input('year_level');
        $semester = (int) $this->input('semester');
        $track = $this->input('track');
        $availableSemesters = match (true) {
            $yearLevel === 3 => [1, 2, 3],
            $yearLevel === 4 && $track === 'NT' => [1],
            default => [1, 2],
        };
        $sectionCodes = array_map(
            fn (int $blockNumber): string => sprintf('%d%d%02d', $yearLevel, $semester, $blockNumber),
            range(1, 5)
        );

        return [
            'name' => ['required', 'string', 'max:255'],
            'student_id' => ['required', 'regex:/^\d{2}-\d{5}$/', 'unique:users,student_id'],
            'email' => [
                'required',
                'email',
                'max:255',
                'ends_with:@g.batstate-u.edu.ph',
                'unique:users,email',
            ],
            'year_level' => ['required', 'integer', 'between:1,4'],
            'track' => [
                'nullable',
                Rule::requiredIf(in_array((int) $this->input('year_level'), [3, 4], true)),
                Rule::prohibitedIf(in_array((int) $this->input('year_level'), [1, 2], true)),
                Rule::in(['BA', 'NT']),
            ],
            'semester' => ['required', 'integer', Rule::in($availableSemesters)],
            'block_id' => [
                'required',
                'integer',
                Rule::exists('blocks', 'id')->where(function (Builder $query) use ($sectionCodes, $yearLevel, $semester, $track): void {
                    $query->where('program', 'BSIT')
                        ->whereIn('section', $sectionCodes)
                        ->where('year_level', $yearLevel)
                        ->where('semester', $semester);

                    if ($yearLevel < 3) {
                        $query->whereNull('track');
                    } elseif ($yearLevel === 4 && $semester === 2) {
                        $query->where('track', 'BA');
                    } else {
                        $query->where('track', $track);
                    }
                }),
            ],
            'password' => ['required', 'confirmed', 'min:8', 'max:12'],
        ];
    }
}
