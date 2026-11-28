<?php

namespace App\Http\Requests\Person;

use App\Enums\GenderEnum;
use App\Enums\PersonTypeEnum;
use App\Rules\UniquePersonPhone;
use App\Traits\NormalizesPersonName;
use App\Traits\NormalizesPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePersonRequest extends FormRequest
{
    use NormalizesPersonName;
    use NormalizesPhone {
        prepareForValidation as normalizePhoneInput;
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizePhoneInput();

        $this->normalizePersonName();
    }

    /**
     * Qualquer utilizador pode indicar o tipo (visitante/membro); sem tipo, a pessoa entra como
     * visitante e é promovida pelas presenças.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::enum(GenderEnum::class)],
            'phone' => ['nullable', 'string', 'regex:'.self::PHONE_REGEX, new UniquePersonPhone],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'class_group_id' => ['nullable', 'integer', 'exists:class_groups,id'],
            'type' => ['sometimes', Rule::enum(PersonTypeEnum::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->phoneMessages(),
            'gender.enum' => 'O género deve ser "male" ou "female".',
            'type.enum' => 'O tipo deve ser "visitor" ou "member".',
            'type.enum' => 'O tipo deve ser "visitor" ou "member".',
            'location_id.exists' => 'Local não encontrado.',
            'class_group_id.exists' => 'Turma não encontrada.',
        ];
    }
}
