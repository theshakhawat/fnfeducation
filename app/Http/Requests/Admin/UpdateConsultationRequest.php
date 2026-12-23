<?php

namespace App\Http\Requests\Admin;

use App\Enums\ConsultationStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ConsultationStatus::class)],
            'admin_note' => ['nullable', 'string', 'max:5000'],
            'student_message' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
