<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Finishing\Identity\Models\User;
use Finishing\Projects\Data\SubmissionData;
use Finishing\Projects\Enums\SubmissionKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The envelope. What is inside is checked by the handler for its kind. */
class FieldSubmissionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', 'uuid'],
            'kind' => ['required', Rule::enum(SubmissionKind::class)],
            'data' => ['required', 'json', 'max:20000'],
            'file' => ['nullable', 'file', 'max:12288'],
        ];
    }

    public function submission(): SubmissionData
    {
        /** @var User $user */
        $user = $this->user();
        $data = json_decode($this->string('data')->toString(), true);
        $file = $this->file('file');

        return new SubmissionData(
            id: strtolower($this->string('id')->toString()),
            kind: SubmissionKind::from($this->string('kind')->toString()),
            userId: $user->id,
            data: is_array($data) ? $data : [],
            file: is_array($file) ? null : $file,
        );
    }
}
