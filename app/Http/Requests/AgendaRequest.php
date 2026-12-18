<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\RequiredOne;

class AgendaRequest extends FormRequest
{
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->edit_model_id) {
            $rule = [
                'agendafile' => "nullable|mimes:pdf,PDF,doc,DOC,docx,DOCX,png,PNG,jpg,JPG,jpeg,JPEG|max:2010",
                'meeting_no' => 'required',
                'goshwara_id' => ['required', new RequiredOne],
                'sequence_no' => 'required|array',
                'sequence_no.*' => 'required|integer|min:1|distinct',
            ];
        } else {
            $rule = [
                'agendafile' => 'nullable|mimes:pdf,PDF,doc,DOC,docx,DOCX,png,PNG,jpg,JPG,jpeg,JPEG|max:2010',
                'meeting_no' => 'required',
                'previous_meeting_minutes' => 'nullable',
                'goshwara_id' => ['required', new RequiredOne],
                'sequence_no' => 'required|array',
                'sequence_no.*' => 'required|integer|min:1|distinct',
            ];
        }

        return $rule;
    }

    public function messages()
    {
        return [
            'agendafile.required' => 'Please select file',
            'agendafile.mimes' => 'Only image, pdf and doc file supported',
            'agendafile.max' => 'File must be less than 2mb',
            'meeting_no.required' => 'Please enter meeting number',
            'goshwara_id.required' => 'Please check atleast one meeting',
            'sequence_no.required' => 'Please enter sequence number for each selected goshwara',
            'sequence_no.*.required' => 'Please enter sequence number for each selected goshwara',
            'sequence_no.*.integer' => 'Sequence number must be a number',
            'sequence_no.*.min' => 'Sequence number must be greater than zero',
            'sequence_no.*.distinct' => 'Sequence numbers must be unique',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $selectedIds = array_map('intval', (array) $this->input('goshwara_id', []));
            $sequenceIds = array_map('intval', array_keys((array) $this->input('sequence_no', [])));

            if (array_diff($selectedIds, $sequenceIds)) {
                $validator->errors()->add(
                    'sequence_no',
                    'Please enter sequence number for each selected goshwara'
                );
            }
        });
    }
}
